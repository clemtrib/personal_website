<?php

namespace App\Models;

use App\Mail\VerifyEmailMailable;
use App\Services\Locales;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Cashier\Billable;

class User extends Authenticatable implements MustVerifyEmail, HasLocalePreference
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, Billable, SoftDeletes;

    /** Durée de conservation des pièces comptables d'un compte supprimé (ARC / Revenu Québec : 6 ans) */
    public const RETENTION_YEARS = 6;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'is_admin',
        'no_tps',
        'no_tvq',
        'neq',
        'slug',
        'headline',
        'bio',
        'freelancer_location',
        'latitude',
        'longitude',
        'show_on_map',
        'profile_visible',
        'billing_name',
        'billing_address_line_1',
        'billing_address_line_2',
        'billing_zip_code',
        'billing_city',
        'billing_province',
        'billing_country',
        'billing_phone',
        'billing_website',
        'billing_logo',
        'billing_product_name',
        'billing_person_name',
        'billing_payment_instructions',
        'invoice_prefix',
        'invoice_next_number',
        'onboarding_completed_at',
        'payment_stripe_secret_key',
        'profile_formation',
        'profile_competences',
        'profile_experiences',
        'hourly_rate_min',
        'services_title',
        'services_intro',
        'daily_rate',
        'profile_photo',
        'public_email',
        'public_phone',
        'public_website',
        'public_linkedin',
        'reminder_delay_1',
        'reminder_delay_2',
        'reminder_message_fr',
        'reminder_message_en',
        'locale',
        'portfolio_template',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'payment_stripe_secret_key',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_last_step',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'password' => 'hashed',
            // Chiffrée avec APP_KEY : perdre APP_KEY rend les clés illisibles (rotation : APP_PREVIOUS_KEYS)
            'payment_stripe_secret_key' => 'encrypted',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
            'profile_visible' => 'boolean',
            'show_on_map' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * Ferme le compte : abonnement annulé, identifiants et profil public effacés, puis suppression douce.
     * Les factures, paiements et clients restent en base pour la durée de conservation légale,
     * puis `accounts:purge-deleted` supprime définitivement le compte et ses données.
     */
    public function closeAccount(): void
    {
        try {
            $this->subscription('default')?->cancelNow();
        } catch (\Throwable) {
            // Non bloquant : l'accès est coupé de toute façon
        }

        $this->forceFill([
            'email'                     => 'supprime-'.$this->id.'-'.Str::lower(Str::random(8)).'@deleted.invalid',
            'password'                  => Str::random(64),
            'remember_token'            => null,
            'google_id'                 => null,
            'payment_stripe_secret_key' => null,
            'slug'                      => null,
            'profile_visible'           => false,
            'show_on_map'               => false,
            'public_email'              => null,
            'public_phone'              => null,
        ])->save();

        $this->delete();
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Vérifie un code TOTP (rejeu refusé) et mémorise le pas utilisé. */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (! filled($this->two_factor_secret)) {
            return false;
        }

        $step = \App\Support\Totp::verify($this->two_factor_secret, $code, $this->two_factor_last_step);
        if ($step === null) {
            return false;
        }

        $this->forceFill(['two_factor_last_step' => $step])->save();

        return true;
    }

    /** Génère de nouveaux codes de récupération ; seuls leurs hachés sont conservés. Retourne les codes en clair. */
    public function regenerateRecoveryCodes(): array
    {
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)))->all();
        $this->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes)])->save();

        return $codes;
    }

    /** Consomme un code de récupération (usage unique). */
    public function useRecoveryCode(string $code): bool
    {
        $hash = hash('sha256', Str::lower(trim($code)));
        $codes = $this->two_factor_recovery_codes ?? [];
        $index = array_search($hash, $codes, true);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public const ACCESS_FULL = 'full';
    /** Paiement de l'abonnement en échec : accès complet pendant les nouvelles tentatives de Stripe */
    public const ACCESS_PAST_DUE = 'past_due';
    /** Abonnement suspendu ou terminé, essai expiré : données consultables et exportables, aucune création */
    public const ACCESS_READ_ONLY = 'read_only';
    /** Jamais abonné ni en essai : page de tarification */
    public const ACCESS_NONE = 'none';

    /** Niveau d'accès au backoffice selon l'essai et l'abonnement */
    public function subscriptionAccess(): string
    {
        if ($this->isAdmin() || $this->onGenericTrial()) {
            return self::ACCESS_FULL;
        }

        $subscription = $this->subscription('default');
        if ($subscription && $subscription->valid()) {
            return $subscription->pastDue() ? self::ACCESS_PAST_DUE : self::ACCESS_FULL;
        }

        return $subscription || $this->trial_ends_at ? self::ACCESS_READ_ONLY : self::ACCESS_NONE;
    }

    /** Un abonnement existe encore chez Stripe (impayé, en retard) : le régler passe par le portail de facturation */
    public function hasPendingSubscription(): bool
    {
        $subscription = $this->subscription('default');

        return $subscription !== null && ! $subscription->ended() && $subscription->stripe_status !== 'incomplete_expired';
    }

    public function sendEmailVerificationNotification(): void
    {
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            ['id' => $this->getKey(), 'hash' => sha1($this->getEmailForVerification())]
        );

        Mail::to($this)->send(new VerifyEmailMailable($url));
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function contractClauses()
    {
        return $this->hasMany(ContractClause::class)->orderBy('order')->orderBy('id');
    }

    public function serviceOffers()
    {
        return $this->hasMany(ServiceOffer::class)->orderBy('order')->orderBy('id');
    }

    /** Templates de page publique (mise en page + palette), voir resources/js/lib/portfolioTemplates.ts */
    /** Identifiant public (URL du profil) : lettres non accentuées, chiffres et tirets uniquement */
    public const SLUG_REGEX = '/^[A-Za-z0-9-]+$/';

    public const PORTFOLIO_TEMPLATES = ['classic', 'column', 'mosaic'];

    public const DEFAULT_PORTFOLIO_TEMPLATE = 'classic';

    public function portfolioTemplate(): string
    {
        return in_array($this->portfolio_template, self::PORTFOLIO_TEMPLATES, true)
            ? $this->portfolio_template
            : self::DEFAULT_PORTFOLIO_TEMPLATE;
    }

    /**
     * Langue des emails envoyés à l'utilisateur (Mail::to($user)) : users.locale si active, sinon langue par défaut.
     */
    public function preferredLocale(): string
    {
        $locales = app(Locales::class);

        return $locales->isSupported($this->locale) ? $this->locale : $locales->defaultCode();
    }

    /**
     * Message de relance personnalisé pour une langue de communication.
     * Deux textes sont saisis (français, anglais) : toute langue anglaise utilise le texte anglais.
     */
    public function reminderMessageFor(?string $locale): string
    {
        return (str_starts_with((string) $locale, 'en') ? $this->reminder_message_en : $this->reminder_message_fr) ?? '';
    }

    /**
     * TJM affiché : valeur saisie ; pour l'admin (portfolio), repli sur config('site.tjm').
     */
    public function effectiveDailyRate(): ?int
    {
        if ($this->daily_rate) {
            return (int) $this->daily_rate;
        }

        return $this->isAdmin() && config('site.tjm') ? (int) config('site.tjm') : null;
    }
}
