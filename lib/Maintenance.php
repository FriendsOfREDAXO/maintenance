<?php

namespace FriendsOfREDAXO\Maintenance;

use FriendsOfREDAXO\TwoFactorAuth\one_time_password;
use rex;
use rex_addon;
use rex_article;
use rex_backend_login;
use rex_clang;
use rex_fragment;
use rex_logger;
use rex_login;
use rex_path;
use rex_response;
use rex_user;
use rex_yrewrite;
use Throwable;

use function chr;
use function count;
use function in_array;
use function is_string;
use function strlen;

use const FILTER_VALIDATE_IP;
use const FILTER_VALIDATE_URL;
use const PHP_URL_HOST;
use const PHP_URL_PATH;

/**
 * Class Maintenance.
 * @package FriendsOfREDAXO\Maintenance
 */
class Maintenance
{
    private static ?rex_addon $addon = null;

    /**
     * Gets the addon instance.
     */
    private static function getAddOn(): rex_addon
    {
        if (null === self::$addon) {
            self::$addon = rex_addon::get('maintenance');
        }
        return self::$addon;
    }

    /**
     * Checks if a URL is valid.
     * @api
     */
    public function checkUrl(string $url): ?bool
    {
        if ('' !== $url) {
            if (false === filter_var($url, FILTER_VALIDATE_URL)) {
                return false;
            }
            return true;
        }
        return null;
    }

    /**
     * Checks if an IP address or CIDR range is valid.
     * Supports both plain IPs ("192.168.1.1") and CIDR notation ("192.168.1.0/24", "2001:db8::/32").
     * @api
     */
    public function checkIp(string $ip): ?bool
    {
        if ('' === $ip) {
            return true;
        }
        if (str_contains($ip, '/')) {
            [$subnet, $prefix] = explode('/', $ip, 2);
            if (false === filter_var($subnet, FILTER_VALIDATE_IP)) {
                return false;
            }
            $maxPrefix = str_contains($subnet, ':') ? 128 : 32;
            if (!ctype_digit($prefix) || (int) $prefix < 0 || (int) $prefix > $maxPrefix) {
                return false;
            }
            return true;
        }
        if (false === filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        return true;
    }

    /**
     * Checks if the current IP is allowed.
     * Supports plain IPs and CIDR ranges (e.g. "192.168.1.0/24", "2001:db8::/32").
     * @api
     */
    public static function isIpAllowed(): bool
    {
        $ip = rex_server('REMOTE_ADDR', 'string', '');
        $allowedIps = (string) self::getConfig('allowed_ips', '');

        if ('' !== $allowedIps) {
            $allowedIpsArray = array_map('trim', explode(',', $allowedIps));
            foreach ($allowedIpsArray as $entry) {
                if ('' !== $entry && self::isIpInCidr($ip, $entry)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Checks if an IP address matches a single IP or a CIDR range.
     * Supports IPv4 and IPv6.
     */
    private static function isIpInCidr(string $ip, string $cidr): bool
    {
        // An invalid prefix would be cast to 0 and match every address
        if (true !== (new self())->checkIp($cidr)) {
            return false;
        }

        if (!str_contains($cidr, '/')) {
            return $ip === $cidr;
        }

        [$subnet, $prefix] = explode('/', $cidr, 2);
        $prefix = (int) $prefix;

        // IPv6
        if (str_contains($ip, ':')) {
            $ipBin = inet_pton($ip);
            $subnetBin = inet_pton($subnet);
            if (false === $ipBin || false === $subnetBin || $prefix < 0 || $prefix > 128) {
                return false;
            }
            $fullBytes = intdiv($prefix, 8);
            $restBits = $prefix % 8;
            $mask = str_repeat("\xff", $fullBytes);
            if ($restBits > 0) {
                $mask .= chr(0xFF & (0xFF << (8 - $restBits)));
            }
            $mask = str_pad($mask, 16, "\x00");
            return ($ipBin & $mask) === ($subnetBin & $mask);
        }

        // IPv4
        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        if (false === $ipLong || false === $subnetLong || $prefix < 0 || $prefix > 32) {
            return false;
        }
        $maskLong = $prefix > 0 ? (~0 << (32 - $prefix)) : 0;
        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }

    /**
     * @api
     * @deprecated the host whitelist has been removed, always returns false
     */
    public static function isHostAllowed(): bool
    {
        return false;
    }

    /**
     * @api
     * @deprecated the YRewrite domain whitelist has been removed, always returns false
     */
    public static function isYrewriteDomainAllowed(): bool
    {
        return false;
    }

    /**
     * YRewrite is not booted in safe mode, although the addon is available.
     *
     * @internal
     */
    public static function isYrewriteActive(): bool
    {
        return !rex::isSafeMode() && rex_addon::get('yrewrite')->isAvailable();
    }

    /**
     * Checks if the current YRewrite domain is in maintenance mode.
     * @api
     */
    public static function isDomainInMaintenance(): bool
    {
        // Check individual domain status
        if (!self::isYrewriteActive()) {
            return false;
        }

        if ($ydomain = rex_yrewrite::getDomainByArticleId(rex_article::getCurrentId(), rex_clang::getCurrentId())) {
            $domainName = $ydomain->getName();
            $domainStatus = (array) self::getConfig('domain_status', []);

            // Check if this specific domain is in maintenance mode
            if (isset($domainStatus[$domainName]) && $domainStatus[$domainName]) {
                return true;
            }
        }

        return false;
    }

    /**
     * Checks if the maintenance secret is valid.
     * @api
     */
    public static function isSecretAllowed(): bool
    {
        $config_secret = (string) self::getConfig('maintenance_secret', '');

        // Check if already logged in with the correct secret
        if ('' !== $config_secret && rex_session('maintenance_secret', 'string', '') === $config_secret) {
            return true;
        }

        $maintenance_secret = rex_request('maintenance_secret', 'string', '');
        $authentication_mode = (string) self::getConfig('authentication_mode', '');

        // Authentifizierung prüfen - für URL-Parameter und auch bei leerem Modus
        $authentication_mode = (string) self::getConfig('authentication_mode', '');
        if (('' === $authentication_mode || 'URL' === $authentication_mode || 'password' === $authentication_mode)
            && '' !== $config_secret
            && $maintenance_secret === $config_secret) {
            rex_set_session('maintenance_secret', $maintenance_secret);
            return true;
        }

        rex_unset_session('maintenance_secret');
        return false;
    }

    /**
     * Checks if the current user is allowed.
     * @api
     */
    public static function isUserAllowed(): bool
    {
        rex_backend_login::createUser();
        $user = rex::getUser();

        // Admins have access regardless of settings, but only after completing 2FA
        if ($user instanceof rex_user && $user->isAdmin()) {
            return !self::is2FARequiredAndNotCompleted();
        }

        // Check if the REDAXO user should be blocked
        $block_frontend_rex_user = (bool) self::getConfig('block_frontend_rex_user', false);

        // If the user is logged in and should not be blocked, check 2FA requirements
        if ($user instanceof rex_user && !$block_frontend_rex_user) {
            // Check if 2factor_auth addon is active and user has 2FA enabled
            if (self::is2FARequiredAndNotCompleted()) {
                return false;
            }
            return true;
        }

        return false;
    }

    /**
     * Checks if 2FA is required and not completed.
     */
    private static function is2FARequiredAndNotCompleted(): bool
    {
        // Check if 2factor_auth addon is available and active
        // Check if 2factor_auth addon exists and is available
        if (!rex_addon::exists('2factor_auth') || !rex_addon::get('2factor_auth')->isAvailable()) {
            return false;
        }

        // Check if the user has 2FA enabled and if OTP verification is required
        try {
            $otp = one_time_password::getInstance();

            // If 2FA is enabled for the user but not verified, deny access
            if ($otp->isEnabled() && !self::isBackendSessionVerified($otp)) {
                return true;
            }
        } catch (Throwable $e) {
            // The second factor can not be checked, so deny access
            rex_logger::logException($e);
            return true;
        }

        return false;
    }

    /**
     * 2factor_auth stores the verification in the backend session namespace, which isVerified() can not see
     * in the frontend. A passkey login replaces the second factor.
     */
    private static function isBackendSessionVerified(one_time_password $otp): bool
    {
        $backendSession = $_SESSION[rex::getProperty('instname') . '_backend'] ?? [];
        if ((bool) ($backendSession['otp_verified'] ?? false)) {
            return true;
        }

        // Available since 2factor_auth 2.5
        return (method_exists($otp, 'isPasskeyLogin') && $otp->isPasskeyLogin())
            || (method_exists($otp, 'isTrustedDevice') && $otp->isTrustedDevice());
    }

    /**
     * Detects whether the current request is a search_it indexer crawl.
     * search_it adds ?search_it_build_index=do-it to URLs it crawls via rex_socket.
     * These requests always originate from the server itself (loopback or server IP).
     */
    private static function isSearchItIndexer(): bool
    {
        $param = rex_get('search_it_build_index', 'string', '');
        if ('' === $param) {
            return false;
        }

        // Security: only trust requests from the server itself
        $remoteAddr = rex_server('REMOTE_ADDR', 'string', '');
        $serverAddr = rex_server('SERVER_ADDR', 'string', '');

        return in_array($remoteAddr, ['127.0.0.1', '::1', $serverAddr], true);
    }

    /**
     * Moves locks and plans along when a YRewrite domain has been renamed. Called on every request.
     */
    public static function checkRenamedDomains(): void
    {
        if (!self::isYrewriteActive()) {
            return;
        }

        $names = [];
        foreach (rex_yrewrite::getDomains() as $domain) {
            if ('default' !== $domain->getName()) {
                $names[(int) $domain->getId()] = $domain->getName();
            }
        }

        $known = (array) self::getConfig('domain_names', []);
        if ([] === $names || $names === $known) {
            return;
        }

        $addon = self::getAddOn();
        $schedules = (array) self::getConfig('schedules', []);
        $schedules['domains'] = DomainNames::move($known, $names, (array) ($schedules['domains'] ?? []));
        $addon->setConfig('schedules', $schedules);
        $addon->setConfig('domain_status', DomainNames::move($known, $names, (array) self::getConfig('domain_status', [])));
        $addon->setConfig('domain_names', $names);
    }

    /**
     * Applies reached start and end times to the lock states. Called on every request.
     */
    public static function checkScheduledMaintenance(): void
    {
        $addon = self::getAddOn();
        $schedules = (array) self::getConfig('schedules', []);
        $domainStatus = (array) self::getConfig('domain_status', []);
        $now = time();
        $changed = false;

        foreach (['frontend', 'backend'] as $area) {
            $entry = Schedule::normalize($schedules[$area] ?? null);
            $locked = self::getBoolConfig('block_' . $area);
            [$newEntry, $newLocked] = Schedule::advance($entry, $locked, $now);

            if ($newLocked !== $locked) {
                $addon->setConfig('block_' . $area, (int) $newLocked);
            }
            if ($newEntry !== $entry) {
                $schedules[$area] = $newEntry;
                $changed = true;
            }
        }

        $domainsChanged = false;
        foreach ((array) ($schedules['domains'] ?? []) as $name => $value) {
            $entry = Schedule::normalize($value);
            $locked = (bool) ($domainStatus[$name] ?? false);
            [$newEntry, $newLocked] = Schedule::advance($entry, $locked, $now);

            if ($newLocked !== $locked) {
                $domainStatus[$name] = $newLocked;
                $domainsChanged = true;
            }
            if ($newEntry !== $entry) {
                $schedules['domains'][$name] = $newEntry;
                $changed = true;
            }
        }

        if ($domainsChanged) {
            $addon->setConfig('domain_status', $domainStatus);
        }
        if ($changed) {
            $addon->setConfig('schedules', $schedules);
        }
    }

    /**
     * Checks frontend access and shows maintenance page if necessary.
     */
    public static function checkFrontend(): void
    {
        rex_login::startSession();

        // Check if the current domain is in maintenance mode (new domain-based logic)
        $domainInMaintenance = self::isDomainInMaintenance();
        $blockFrontend = self::getBoolConfig('block_frontend', false);

        // If neither frontend blocking nor domain-based maintenance is active, allow access
        if (!$blockFrontend && !$domainInMaintenance) {
            return;
        }

        // Allow search_it indexer requests originating from the server itself.
        // search_it crawls articles via HTTP socket with ?search_it_build_index=do-it.
        // These requests come from loopback/server IP and must receive real content, not the maintenance page.
        if (self::isSearchItIndexer()) {
            return;
        }

        // If the IP address is allowed, do not block the request
        if (self::isIpAllowed()) {
            return;
        }

        // If the secret/password is correct, do not block the request
        if (self::isSecretAllowed()) {
            return;
        }

        // If the user is allowed (admin or non-blocked editor), do not block the request
        if (self::isUserAllowed()) {
            return;
        }

        // If the sitemap is requested, do not block the request
        $REQUEST_URI = rex_server('REQUEST_URI', 'string', '');

        $allowedUris = [
            '/_clear_cache/_clear_cache.php',
            '/sitemap.xml',
        ];

        // Exclude maintenance mode only for exact paths:
        if (in_array($REQUEST_URI, $allowedUris, true)) {
            // Maintenance mode NOT active – allow request
            return;
        }

        // Block everything that has not been allowed so far as chosen in the settings
        $redirect_url = (string) self::getConfig('redirect_frontend_to_url', '');
        $responsecode = (int) self::getConfig('http_response_code', 503);

        // Silent mode: only send the HTTP status, no content
        if (self::getBoolConfig('silent_mode')) {
            header('HTTP/1.1 ' . $responsecode);
            $retryAfter = (int) self::getConfig('retry_after', 0);
            if ($retryAfter > 0) {
                header('Retry-After: ' . $retryAfter);
            }
            rex_response::sendCacheControl();
            exit;
        }

        // Redirect if configured
        if ('' !== $redirect_url && !self::isRedirectLoop($redirect_url, 'frontend')) {
            rex_response::setStatus(rex_response::HTTP_MOVED_TEMPORARILY);
            rex_response::sendRedirect($redirect_url);
        }

        // Show maintenance page
        $mpage = new rex_fragment();
        header('HTTP/1.1 ' . $responsecode);

        // Retry-After Header setzen, wenn konfiguriert
        $retryAfter = (int) self::getConfig('retry_after', 0);
        if ($retryAfter > 0) {
            header('Retry-After: ' . $retryAfter);
        }

        // Cache-Header setzen, damit die Seite nicht gecacht wird
        rex_response::sendCacheControl();

        exit($mpage->parse('maintenance/frontend.php'));
    }

    /**
     * Checks backend access and shows maintenance page if necessary.
     */
    public static function checkBackend(): void
    {
        // Allow access if current user is admin
        $currentUser = rex::getUser();
        if ($currentUser instanceof rex_user && $currentUser->isAdmin()) {
            return;
        }

        // Allow access if impersonator exists and is admin
        $impersonator = rex::getImpersonator();
        if ($impersonator instanceof rex_user && $impersonator->isAdmin()) {
            return;
        }

        // Block non-admin users (including impersonated non-admin users)
        if ($currentUser instanceof rex_user) {
            $redirect_url = (string) self::getConfig('redirect_backend_to_url', '');
            if ('' !== $redirect_url && !self::isRedirectLoop($redirect_url, 'backend')) {
                rex_response::sendRedirect($redirect_url);
            }
            $mpage = new rex_fragment();
            $responsecode = (int) self::getConfig('http_response_code', 503);
            header('HTTP/1.1 ' . $responsecode);

            // Retry-After Header setzen, wenn konfiguriert
            $retryAfter = (int) self::getConfig('retry_after', 0);
            if ($retryAfter > 0) {
                header('Retry-After: ' . $retryAfter);
            }

            // Cache-Header setzen, damit die Seite nicht gecacht wird
            rex_response::sendCacheControl();

            exit($mpage->parse('maintenance/backend.php'));
        }
    }

    /**
     * Sets maintenance mode indicators in backend.
     */
    public static function setIndicators(): void
    {
        $page = self::getAddOn()->getProperty('page');

        if (self::getBoolConfig('block_backend', false)) {
            $page['title'] .= ' <span class="label maintenance-label pull-right">B</span>';
            $page['icon'] .= ' fa-toggle-on block_backend text-danger';
            self::getAddOn()->setProperty('page', $page);
        }

        [$lockedDomains, $domains] = self::countLockedDomains();
        if (self::getBoolConfig('block_frontend', false) || ($domains > 0 && $lockedDomains === $domains)) {
            $page['title'] .= ' <span class="label maintenance-label pull-right">F</span>';
            $page['icon'] .= ' fa-toggle-on block_frontend text-danger';
        } elseif ($lockedDomains > 0) {
            $title = self::getAddOn()->i18n('maintenance_indicator_domains', (string) $lockedDomains, (string) $domains);
            $page['title'] .= ' <span class="label maintenance-label maintenance-label-partial pull-right" title="' . $title . '">F</span>';
            $page['icon'] .= ' fa-toggle-on block_frontend text-danger';
        }

        self::getAddOn()->setProperty('page', $page);
    }

    /**
     * @return array{int, int} Number of locked domains and of all domains
     */
    private static function countLockedDomains(): array
    {
        if (!self::isYrewriteActive()) {
            return [0, 0];
        }

        $domains = rex_yrewrite::getDomains();
        unset($domains['default']);
        $locked = array_intersect_key(array_filter((array) self::getConfig('domain_status', [])), $domains);

        return [count($locked), count($domains)];
    }

    /**
     * Shows maintenance announcement.
     * @api
     */
    public static function showAnnouncement(): void
    {
        echo self::getAnnouncement();
    }

    /**
     * Gets maintenance announcement if within announcement period.
     * @api
     */
    public static function getAnnouncement(): string
    {
        return self::getActiveAnnouncement('announcement');
    }

    /**
     * Gets the backend announcement if within its period.
     */
    public static function getBackendAnnouncement(): string
    {
        return self::getActiveAnnouncement('backend_announcement');
    }

    private static function getActiveAnnouncement(string $key): string
    {
        $start = strtotime((string) self::getConfig($key . '_start_date', ''));
        $end = strtotime((string) self::getConfig($key . '_end_date', ''));
        $now = time();

        if (false !== $start && false !== $end && $now >= $start && $now <= $end) {
            return (string) self::getConfig($key, '');
        }

        return '';
    }

    /**
     * Gets the text of the frontend maintenance page.
     */
    public static function getFrontendText(): string
    {
        $text = self::getConfig('maintenance_frontend_text');
        if (null !== $text) {
            return (string) $text;
        }

        // Not migrated yet
        return implode(' / ', array_filter([
            (string) self::getConfig('maintenance_text_de', 'Diese Website ist vorübergehend nicht erreichbar.'),
            (string) self::getConfig('maintenance_text_en', 'This website is temporarily unavailable.'),
        ], static fn (string $part) => '' !== $part));
    }

    /**
     * Checks if a redirect of the given area would end up at the lock of the same host again.
     */
    public static function isRedirectLoop(string $url, string $area): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || strtolower($host) !== strtolower(explode(':', rex_server('HTTP_HOST', 'string', ''))[0])) {
            return false;
        }

        // Path relative to the installation, which may be in a subdirectory
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $base = trim((string) parse_url(rex::getServer(), PHP_URL_PATH), '/');
        if ('' !== $base) {
            if (!str_starts_with($path . '/', $base . '/')) {
                return false;
            }
            $path = trim(substr($path, strlen($base)), '/');
        }

        $isBackend = str_starts_with($path . '/', basename(rex_path::backend()) . '/');
        if ('backend' === $area) {
            return $isBackend;
        }

        // Static files are delivered without passing the lock
        $isStaticFile = '' !== $path && !str_ends_with($path, '.php') && is_file(rex_path::frontend($path));

        return !$isBackend && !$isStaticFile;
    }

    /**
     * Gets config value with type casting.
     */
    private static function getConfig(string $key, mixed $default = null): mixed
    {
        return self::getAddOn()->getConfig($key, $default);
    }

    /**
     * Gets boolean config value.
     */
    private static function getBoolConfig(string $key, bool $default = false): bool
    {
        return (bool) self::getConfig($key, $default);
    }
}
