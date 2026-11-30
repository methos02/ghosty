<?php

namespace App\Providers;

use App\Helpers\TokenCookieSettingsHelper;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Novel;
use App\Models\NovelCover;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        JsonResource::withoutWrapping();

        $this->enforceMorphMap();
        $this->resolveAccessTokenFromCookie();
        $this->defineAuthRateLimiters();
        $this->defineContentRateLimiters();
        $this->defineReadingRateLimiters();
        $this->defineNotificationRateLimiter();
        $this->defineAccountRateLimiters();
    }

    private function enforceMorphMap(): void
    {
        Relation::enforceMorphMap([
            'chapter' => Chapter::class,
            'comment' => Comment::class,
            'novel' => Novel::class,
            'novel_cover' => NovelCover::class,
            'user' => User::class,
        ]);
    }

    /**
     * @see backend/memory-bank/decisions/ADR-04-token-en-cookie-httponly.md
     */
    private function resolveAccessTokenFromCookie(): void
    {
        Sanctum::getAccessTokenFromRequestUsing(function (Request $request): ?string {
            $cookieToken = $request->cookie(TokenCookieSettingsHelper::fromConfig()->name);

            return is_string($cookieToken) && $cookieToken !== '' ? $cookieToken : null;
        });
    }

    /**
     * @see backend/memory-bank/decisions/ADR-05-rate-limiting-des-routes-auth.md
     */
    private function defineAuthRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = $request->string('identifier')->lower()->toString();

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip() ?? '');
        });
    }

    /**
     * @see backend/memory-bank/decisions/ADR-08-soutien-positif-et-continuite-automatique.md
     */
    private function defineContentRateLimiters(): void
    {
        RateLimiter::for('like', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.likes.per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });

        RateLimiter::for('comment', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.comments.per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });

        RateLimiter::for('novel', function (Request $request): Limit {
            $perHour = Config::integer('ghosty.novels.creations_per_hour');

            return Limit::perHour($perHour)->by((string) $request->user()?->id);
        });

        RateLimiter::for('chapter-write', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.chapters.writes_per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });

        RateLimiter::for('report', function (Request $request): Limit {
            $perHour = Config::integer('ghosty.reports.per_hour');

            return Limit::perHour($perHour)->by((string) $request->user()?->id);
        });

        RateLimiter::for('cover-upload', function (Request $request): Limit {
            $perHour = Config::integer('ghosty.covers.uploads_per_hour');

            return Limit::perHour($perHour)->by((string) $request->user()?->id);
        });
    }

    /**
     * @see backend/memory-bank/decisions/ADR-10-notifications-in-app-agregees.md
     */
    private function defineNotificationRateLimiter(): void
    {
        RateLimiter::for('notification-read', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.notifications.reads_per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });
    }

    /**
     * @see backend/memory-bank/decisions/ADR-20-identite-et-gestion-du-compte.md
     */
    private function defineAccountRateLimiters(): void
    {
        RateLimiter::for('account', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.account.per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });

        RateLimiter::for('username-availability', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.account.username_checks_per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });
    }

    /**
     * @see backend/memory-bank/decisions/ADR-12-suivi-de-branche-et-parcours-de-lecture.md
     */
    private function defineReadingRateLimiters(): void
    {
        RateLimiter::for('chapter-read', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.reading.reads_per_minute');

            return Limit::perMinute($perMinute)->by($request->ip() ?? '');
        });

        RateLimiter::for('follow', function (Request $request): Limit {
            $perMinute = Config::integer('ghosty.reading.follows_per_minute');

            return Limit::perMinute($perMinute)->by((string) $request->user()?->id);
        });
    }
}
