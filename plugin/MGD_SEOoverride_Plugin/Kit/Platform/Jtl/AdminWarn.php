<?php

declare(strict_types=1);

namespace Plugin\MGD_SEOoverride_Plugin\Kit\Platform\Jtl;

use Plugin\MGD_SEOoverride_Plugin\Kit\License\FreeIntegrity;

// Hinweis in der Admin-Glocke + Mail an die Shop-Adresse, wirft nie
final class AdminWarn
{
    public static function notice(string $product, string $name): void
    {
        try {
            $c = '\\JTL\\Backend\\Notification';
            if (class_exists($c) && method_exists($c, 'getInstance')) {
                $c::getInstance()->add(1, $name . ': Dateien weichen ab', sprintf(FreeIntegrity::WARN, $name), null, 'mgd-integrity-' . $product);
            }
        } catch (\Throwable) {
        }
    }

    public static function mail(string $subject, string $body): bool
    {
        try {
            $shop = '\\JTL\\Shop';
            $class = '\\JTL\\Mail\\Mail\\Mail';
            if (!class_exists($shop) || !class_exists($class)) {
                return false;
            }
            $m = new $class();
            // Absender-Adresse vom Shop = Adresse vom Betreiber
            $to = $m->getFromMail();
            if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
                return false;
            }
            $m->setToMail($to);
            $m->setToName($m->getFromName());
            $m->setSubject($subject);
            $m->setBodyText($body);
            $m->setBodyHTML(nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')));
            $m->setLanguage($shop::Lang()->getDefaultLanguage());

            return (bool) $shop::Container()->get('JTL\\Mail\\Mailer')->sendPreparedMail($m);
        } catch (\Throwable) {
            return false;
        }
    }
}
