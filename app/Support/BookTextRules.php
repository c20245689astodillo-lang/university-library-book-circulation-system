<?php

namespace App\Support;

class BookTextRules
{
    /*
    |--------------------------------------------------------------------------
    | TITLE AND AUTHOR RULES
    |--------------------------------------------------------------------------
    */

    public static function titleCase(string $value): string
    {
        return mb_convert_case(mb_strtolower(trim($value), 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    public static function isValidTitle(string $value): bool
    {
        return preg_match('~\p{N}~u', $value) !== 1
            && preg_match('~^[\p{L}\p{M}\s.,:;!?&\x27\x{2019}"()\[\]/_#@+\-]+$~u', $value) === 1
            && preg_match('~\p{L}~u', $value) === 1
            && preg_match('~(\p{L})\1{4,}~iu', $value) !== 1
            && preg_match('~\p{N}{4,}~u', $value) !== 1
            && ! self::hasSuspiciousLetterSequence($value);
    }

    public static function isValidAuthorName(string $value): bool
    {
        return preg_match('~\p{N}~u', $value) !== 1
            && preg_match('~^[\p{L}\p{M}]+(?:[ .,\x27\x{2019}\-]+[\p{L}\p{M}]+)*\.?$~u', $value) === 1
            && preg_match('~(\p{L})\1{4,}~iu', $value) !== 1
            && ! self::hasUnusualAuthorVowelSequence($value)
            && ! self::hasSuspiciousLetterSequence($value);
    }

    public static function hasUnusualAuthorVowelSequence(string $value): bool
    {
        $words = preg_split('~[^\p{L}\p{M}]+~u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            if (preg_match('~([aeiouyÿ])([aeiouyÿ])\1\2~iu', $word) === 1) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | PUBLISHER RULES
    |--------------------------------------------------------------------------
    */

    public static function isValidPublisherName(string $value): bool
    {
        return preg_match('~\p{N}~u', $value) !== 1
            && preg_match('~^[\p{L}\p{M}]+(?:[ .,&\x27\x{2019}()/\-]+[\p{L}\p{M}]+)*\.?$~u', $value) === 1
            && preg_match('~(\p{L})\1{4,}~iu', $value) !== 1
            && ! self::hasUnusualPublisherVowelSequence($value)
            && ! self::hasSuspiciousLetterSequence($value);
    }

    public static function hasUnusualPublisherVowelSequence(string $value): bool
    {
        $words = preg_split('~[^\p{L}\p{M}]+~u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            $word = preg_replace('~q(?:ueu[ei])~iu', 'q', $word) ?? $word;

            if (preg_match('~[aeiouyÿ]{4,}~iu', $word) === 1) {
                return true;
            }
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | SHARED TEXT CHECKS
    |--------------------------------------------------------------------------
    */

    public static function hasSuspiciousLetterSequence(string $value): bool
    {
        $words = preg_split('~[^\p{L}\p{M}]+~u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            if (preg_match('~^[\p{Latin}\p{M}]+$~u', $word) !== 1) {
                continue;
            }

            if (in_array(mb_strtolower($word, 'UTF-8'), ['mapeh', 'css'], true)) {
                continue;
            }

            $normalizedWord = mb_strtolower($word, 'UTF-8');

            if (
                mb_strlen($word, 'UTF-8') <= 4 &&
                preg_match('~(?:[bcdfghjklmnpqrstvwxyz]j|j[bcdfghjklmnpqrstvwxyz])~i', $word) === 1 &&
                ! in_array($normalizedWord, ['bj', 'dj', 'jr'], true)
            ) {
                return true;
            }

            if (
                preg_match('~hd~i', $word) === 1 ||
                preg_match('~(?:br|dh|eh|agh)$~i', $word) === 1
            ) {
                return true;
            }

            if (
                mb_strlen($word, 'UTF-8') >= 7 &&
                preg_match('~j[bcdfghjklmnpqrstvwxyz]~i', $word) === 1
            ) {
                return true;
            }

            if (
                preg_match('~gh$~i', $word) === 1 &&
                preg_match('~(?:augh|eigh|igh|ough)$~i', $word) !== 1
            ) {
                return true;
            }

            $hasVowel = preg_match('~[aeiouy]~i', $word) === 1;

            if (preg_match('~^[A-Za-z]{5,}$~', $word) === 1 && ! $hasVowel) {
                return true;
            }

            $clusterWord = preg_replace('~^mc(?=[a-z])~i', 'mc-', $word) ?? $word;

            if (preg_match_all('~[bcdfghjklmnpqrstvwxz]{3,}~i', $clusterWord, $matches) > 0) {
                $commonClusters = ['chr', 'cks', 'ckw', 'cts', 'ght', 'ksh', 'lch', 'lds', 'lfs', 'lks', 'lls', 'lms', 'lps', 'lts', 'lth', 'mpl', 'mpt', 'mpst', 'nch', 'nds', 'ndr', 'ngl', 'ngs', 'ngst', 'ngth', 'ngths', 'nks', 'nps', 'ntr', 'ntl', 'nts', 'ppl', 'phr', 'rch', 'rds', 'rks', 'rld', 'rms', 'rns', 'rps', 'rst', 'rth', 'rths', 'rts', 'sch', 'schm', 'schw', 'scr', 'shr', 'sph', 'spl', 'spr', 'str', 'sts', 'tch', 'thr', 'xth'];

                foreach ($matches[0] as $cluster) {
                    if (! in_array(strtolower($cluster), $commonClusters, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
