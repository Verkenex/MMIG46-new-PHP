<?php

declare(strict_types=1);

namespace MMIG46\Services;

use MMIG46\Core\DB;

final class InvoiceExport
{
    /** @return resource A readable stream for the completed ZIP archive. */
    public static function create(mixed $from, mixed $until, bool $includeExported)
    {
        $from = self::dateFilter($from, 'Von');
        $until = self::dateFilter($until, 'Bis');
        if ($from !== '' && $until !== '' && $from > $until) {
            throw new \InvalidArgumentException('Das Bis-Datum muss am oder nach dem Von-Datum liegen.');
        }
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Für den Rechnungsexport muss die PHP-Erweiterung zip aktiviert sein.');
        }

        $documents = [
            'pdf_exported_at' => ['date' => 'invoice_date', 'cancellation' => false],
            'cancellation_pdf_exported_at' => ['date' => 'DATE(cancelled_at)', 'cancellation' => true],
        ];
        $conditions = [];
        $params = [];
        foreach ($documents as $column => $document) {
            $filter = [$document['cancellation'] ? "status='cancelled'" : "status IN ('finalized','sent','paid','cancelled')"];
            if (!$includeExported) {
                $filter[] = "$column IS NULL";
            }
            if ($from !== '') {
                $filter[] = $document['date'] . ' >= ?';
                $params[] = $from;
            }
            if ($until !== '') {
                $filter[] = $document['date'] . ' <= ?';
                $params[] = $until;
            }
            $conditions[$column] = '(' . implode(' AND ', $filter) . ')';
        }

        $pdo = DB::pdo();
        $path = tempnam(sys_get_temp_dir(), 'mmig-invoices-');
        if ($path === false) {
            throw new \RuntimeException('Temporäre Datei für den ZIP-Export konnte nicht angelegt werden.');
        }

        $zip = new \ZipArchive();
        $stream = null;
        try {
            $pdo->beginTransaction();
            $original = $conditions['pdf_exported_at'];
            $cancellation = $conditions['cancellation_pdf_exported_at'];
            $stmt = $pdo->prepare("SELECT id, invoice_number, pdf_storage_key, pdf_sha256,
                cancellation_pdf_storage_key, cancellation_pdf_sha256,
                $original AS export_original, $cancellation AS export_cancellation
                FROM invoices WHERE $original OR $cancellation ORDER BY id FOR UPDATE");
            $stmt->execute(array_merge($params, $params));
            $invoices = $stmt->fetchAll();
            if ($invoices === []) {
                throw new \RuntimeException('Für diese Auswahl sind keine Rechnungsdokumente zum Export verfügbar.');
            }

            if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Das ZIP-Archiv konnte nicht geöffnet werden.');
            }

            $exportedAt = gmdate('Y-m-d H:i:s');
            $updates = [
                'export_original' => $pdo->prepare('UPDATE invoices SET pdf_exported_at=? WHERE id=?'),
                'export_cancellation' => $pdo->prepare('UPDATE invoices SET cancellation_pdf_exported_at=? WHERE id=?'),
            ];
            foreach ($invoices as $invoice) {
                $number = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $invoice['invoice_number']);
                foreach ($updates as $flag => $update) {
                    if (!$invoice[$flag]) {
                        continue;
                    }
                    $isCancellation = $flag === 'export_cancellation';
                    $filename = ($isCancellation ? 'Storno-' : 'Rechnung-') . $number . '.pdf';
                    if (!$zip->addFile(InvoiceWorkflow::pdfPath($invoice, $isCancellation), $filename)) {
                        throw new \RuntimeException('PDF konnte nicht zum ZIP hinzugefügt werden: ' . $filename);
                    }
                    $update->execute([$exportedAt, $invoice['id']]);
                }
            }

            if (!$zip->close()) {
                throw new \RuntimeException('Das ZIP-Archiv konnte nicht fertiggestellt werden.');
            }
            $stream = fopen($path, 'rb');
            if ($stream === false) {
                throw new \RuntimeException('Das ZIP-Archiv konnte nicht gelesen werden.');
            }

            $pdo->commit();
            return $stream;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (is_resource($stream)) {
                fclose($stream);
            }
            throw $e;
        } finally {
            unset($zip);
            unlink($path);
        }
    }

    private static function dateFilter(mixed $value, string $label): string
    {
        if ($value === '') {
            return '';
        }
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value || (int) $date->format('Y') < 1000) {
            throw new \InvalidArgumentException('Ungültiges ' . $label . '-Datum.');
        }
        return $value;
    }
}
