<?php

namespace App\Console\Commands;

use App\Services\Locales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\Finder;

/**
 * Vérifie les traductions d'interface (voir plans/multilingue.md, § 5c).
 *
 * - Extrait les clés du code : appels à __, trans_choice et @lang côté PHP/Blade ;
 *   appels à t, tc, $t, $tc, trans, transChoice et transKey côté Vue/TS (premier argument littéral).
 * - Compare avec lang/fr_CA.json (langue source : clé = texte français) et les autres langues.
 * - --sync réécrit lang/fr_CA.json avec exactement les clés trouvées dans le code.
 *
 * Code de retour non nul si des clés manquent (utilisable en CI).
 */
class LangCheck extends Command
{
    protected $signature = 'lang:check
        {locale? : Langue à vérifier (par défaut : toutes les langues qui ont un fichier lang/{code}.json)}
        {--sync : Réécrit lang/fr_CA.json à partir des clés trouvées dans le code}
        {--list : Affiche les clés manquantes}';

    protected $description = 'Liste les traductions d\'interface manquantes ou obsolètes';

    private const PHP_PATTERN = '/(?:__|trans_choice|@lang)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/s';

    private const JS_PATTERN = '/(?<![\w.])\$?(?:t|tc|trans|transChoice|transKey)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"|`(?:[^`\\\\$]|\\\\.)*`)/s';

    public function handle(Locales $locales): int
    {
        $keys = $this->extractKeys();
        $sourcePath = lang_path(Locales::SOURCE.'.json');

        if ($this->option('sync')) {
            // Les valeurs existantes sont conservées (ex. clé anglaise héritée du kit de démarrage traduite en français)
            $existing = $locales->readTranslations(Locales::SOURCE);
            $this->writeJson($sourcePath, array_combine($keys, array_map(fn ($key) => $existing[$key] ?? $key, $keys)));
            $this->info(sprintf('%s : %d clés écrites.', basename($sourcePath), count($keys)));
        }

        $source = $locales->readTranslations(Locales::SOURCE);
        $missingInSource = array_values(array_diff($keys, array_keys($source)));
        $unused = array_values(array_diff(array_keys($source), $keys));

        $this->line(sprintf('<info>%s</info> (source) : %d clés dans le code, %d manquantes, %d inutilisées.',
            Locales::SOURCE, count($keys), count($missingInSource), count($unused)));
        $this->listKeys($missingInSource, 'manquante');

        $failed = $missingInSource !== [];

        foreach ($this->localesToCheck() as $code) {
            $translations = $locales->readTranslations($code);
            $missing = array_values(array_filter($keys, fn ($key) => blank($translations[$key] ?? null)));
            $coverage = $locales->coverage($code);

            $this->line(sprintf('<info>%s</info> : %d %% traduit, %d clés manquantes (repli sur le français).',
                $code, $coverage['percent'], count($missing)));
            $this->listKeys($missing, 'manquante');

            $failed = $failed || ($this->argument('locale') && $missing !== []);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return string[] clés triées, sans doublon */
    public function extractKeys(): array
    {
        $keys = [];

        $php = (new Finder)->files()->in([app_path(), resource_path('views')])->name('*.php');
        foreach ($php as $file) {
            $keys = array_merge($keys, $this->match(self::PHP_PATTERN, $file->getContents()));
        }

        $js = (new Finder)->files()->in(resource_path('js'))->name(['*.vue', '*.ts', '*.js'])->notPath('components/ui');
        foreach ($js as $file) {
            $keys = array_merge($keys, $this->match(self::JS_PATTERN, $file->getContents()));
        }

        // Les clés de groupe Laravel (validation.required, passwords.sent…) vivent dans lang/{code}/*.php
        $keys = array_filter($keys, fn ($key) => $key !== '' && !preg_match('/^[a-z_]+(\.[a-z_]+)+$/', $key));
        $keys = array_values(array_unique($keys));
        sort($keys, SORT_STRING);

        return $keys;
    }

    /** @return string[] */
    private function match(string $pattern, string $content): array
    {
        preg_match_all($pattern, $content, $matches);

        return array_map(fn ($literal) => $this->unquote($literal), $matches[1]);
    }

    private function unquote(string $literal): string
    {
        $quote = $literal[0];
        $body = substr($literal, 1, -1);

        return preg_replace_callback('/\\\\(.)/s', fn ($m) => match ($m[1]) {
            'n' => $quote === "'" ? '\\n' : "\n",
            $quote, '\\' => $m[1],
            default => '\\'.$m[1],
        }, $body);
    }

    /** @return string[] */
    private function localesToCheck(): array
    {
        if ($code = $this->argument('locale')) {
            return [$code];
        }

        return collect(File::glob(lang_path('*.json')))
            ->map(fn ($path) => basename($path, '.json'))
            ->reject(fn ($code) => $code === Locales::SOURCE)
            ->values()
            ->all();
    }

    private function listKeys(array $keys, string $label): void
    {
        if (!$this->option('list') || !$keys) {
            return;
        }

        foreach ($keys as $key) {
            $this->line("  - [{$label}] ".str_replace("\n", '\n', $key));
        }
    }

    private function writeJson(string $path, array $data): void
    {
        ksort($data, SORT_STRING);
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }
}
