<?php

namespace App\Support;

/**
 * Nettoyage du HTML produit par l'éditeur (Quill) : mise en forme simple uniquement, sans aucun attribut
 * (pas de style, de lien ni de gestionnaire d'événement). Utilisé pour le texte des clauses de contrat.
 */
class HtmlSanitizer
{
    public const ALLOWED = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ol', 'ul', 'li'];

    public static function clean(?string $html): string
    {
        $html = (string) $html;
        // Le contenu des balises dangereuses est supprimé avec elles
        $html = preg_replace('#<(script|style|iframe|object|embed|template)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = strip_tags($html, self::ALLOWED);
        // Retire tous les attributs des balises autorisées
        $tags = implode('|', self::ALLOWED);
        $html = preg_replace('#<(/?)('.$tags.')\b[^>]*?(/?)>#i', '<$1$2$3>', $html);

        return trim($html);
    }
}
