<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function export(Request $request): Response|StreamedResponse
    {
        $locale = $request->string('locale')->toString();
        $locale = $locale === '' ? null : $locale;

        if ($locale !== null) {
            return $this->exportSingleLocale($locale);
        }

        return $this->exportAllLocalesStreamed();
    }


    private function exportSingleLocale(string $locale): Response
    {
        $pdo  = DB::getPdo();
        $stmt = $pdo->prepare(
            'SELECT `key`, `value` FROM `translations`
             WHERE `deleted_at` IS NULL AND `locale_code` = ?
             ORDER BY `key`'
        );
        $stmt->execute([$locale]);

        $translations = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
        $stmt->closeCursor();

        $json = json_encode(
            ['locale' => $locale, 'translations' => $translations],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        return response($json, 200, ['Content-Type' => 'application/json']);
    }

    private function exportAllLocalesStreamed(): StreamedResponse
    {
        return new StreamedResponse(function (): void {
            $pdo     = DB::getPdo();
            $isMysql = DB::getDriverName() === 'mysql';

            if ($isMysql) {
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            }

            $stmt = $pdo->prepare(
                'SELECT `locale_code`, `key`, `value` FROM `translations`
                 WHERE `deleted_at` IS NULL
                 ORDER BY `locale_code`, `key`'
            );
            $stmt->execute();

            $first         = true;
            $currentLocale = null;
            $group         = [];

            echo '{';

            while ($row = $stmt->fetch(\PDO::FETCH_NUM)) {
                [$localeCode, $key, $value] = $row;

                if ($localeCode !== $currentLocale) {
                    // Flush the previous locale group.
                    if ($currentLocale !== null) {
                        if (! $first) {
                            echo ',';
                        }
                        echo json_encode($currentLocale, JSON_UNESCAPED_UNICODE)
                            . ':'
                            . json_encode($group, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $first = false;
                        $group = [];
                    }
                    $currentLocale = $localeCode;
                }

                $group[$key] = $value;
            }

            if ($currentLocale !== null) {
                if (! $first) {
                    echo ',';
                }
                echo json_encode($currentLocale, JSON_UNESCAPED_UNICODE)
                    . ':'
                    . json_encode($group, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            echo '}';

            $stmt->closeCursor();

            if ($isMysql) {
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            }
        }, 200, [
            'Content-Type' => 'application/json',
        ]);
    }
}
