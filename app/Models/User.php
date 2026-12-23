<?php

namespace App\Models;

use App\Mail\VerifyEmailMailable;
use App\Services\Locales;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Laravel\Cashier\Billable;

class User extends Authenticatable implements MustVerifyEmail, HasLocalePreference
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, Billable;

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
            'is_admin' => 'boolean',
            'profile_visible' => 'boolean',
            'show_on_map' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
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
