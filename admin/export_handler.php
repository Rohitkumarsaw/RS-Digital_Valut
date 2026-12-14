<?php
require_once __DIR__ . '/../config/db.php';
requireAdmin();

$siteTitle = getSiteTitle($pdo);
$format = strtolower(trim($_GET['format'] ?? 'json'));
$categoryFilter = trim($_GET['category'] ?? 'all');
$visibilityFilter = trim($_GET['visibility'] ?? 'all');

$allowedFormats = ['pdf', 'html', 'csv', 'json', 'txt'];
if (!in_array($format, $allowedFormats, true)) {
    http_response_code(400);
    exit('Invalid export format.');
}

// Build filtered query
$where = [];
$params = [];
$catLabel = 'All_Categories';

if ($categoryFilter !== '' && $categoryFilter !== 'all') {
    $catStmt = $pdo->prepare("SELECT id, name, slug FROM categories WHERE slug = ? OR id = ? LIMIT 1");
    $catStmt->execute([$categoryFilter, $categoryFilter]);
    $catRow = $catStmt->fetch();
    if ($catRow) {
        $where[] = "v.category_id = ?";
        $params[] = (int)$catRow['id'];
        $catLabel = preg_replace('/[^A-Za-z0-9_-]+/', '_', $catRow['name']);
    }
}

if ($visibilityFilter === 'public' || $visibilityFilter === 'private') {
    $where[] = "v.visibility = ?";
    $params[] = $visibilityFilter;
}

$sql = "
    SELECT v.id, c.name AS category, c.slug AS category_slug, c.accent_color, v.title, v.handle_or_url,
           v.linked_account, v.account_status, v.visibility, v.notes, v.is_pinned, v.created_at
    FROM vault_items v
    INNER JOIN categories c ON v.category_id = c.id
";
if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY c.id ASC, v.is_pinned DESC, v.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$dateTag = date('Y-m-d_His');
$baseFilename = "RS_Vault_{$catLabel}_{$dateTag}";

// 1. JSON EXPORT
if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    header("Content-Disposition: attachment; filename={$baseFilename}.json");
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// 2. CSV EXPORT
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename={$baseFilename}.csv");
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, ['ID', 'Category', 'Title', 'Handle_Or_URL', 'Linked_Account', 'Status', 'Visibility', 'Notes', 'Pinned', 'Created_At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['category'],
            $r['title'],
            $r['handle_or_url'],
            $r['linked_account'] ?? '',
            $r['account_status'],
            $r['visibility'],
            $r['notes'] ?? '',
            $r['is_pinned'],
            $r['created_at']
        ]);
    }
    fclose($out);
    exit;
}

// 3. TXT EXPORT
if ($format === 'txt') {
    header('Content-Type: text/plain; charset=utf-8');
    header("Content-Disposition: attachment; filename={$baseFilename}.txt");

    echo "====================================================================\n";
    echo "  " . strtoupper($siteTitle) . " — VAULT BACKUP REPORT\n";
    echo "  Category : " . str_replace('_', ' ', $catLabel) . "\n";
    echo "  Filter   : " . ucfirst($visibilityFilter) . " | Total Items: " . count($rows) . "\n";
    echo "  Exported : " . date('d M Y, h:i A') . "\n";
    echo "====================================================================\n\n";

    if (empty($rows)) {
        echo "No items found for this selection.\n";
    } else {
        foreach ($rows as $idx => $r) {
            $num = $idx + 1;
            echo "[{$num}] {$r['title']} ({$r['category']})\n";
            echo "    URL / Handle : {$r['handle_or_url']}\n";
            if (!empty($r['linked_account'])) {
                echo "    Linked ID    : {$r['linked_account']}\n";
            }
            echo "    Status       : {$r['account_status']} | Visibility: " . ucfirst($r['visibility']) . ($r['is_pinned'] ? " | Pinned" : "") . "\n";
            if (!empty($r['notes'])) {
                echo "    Notes        : {$r['notes']}\n";
            }
            echo "--------------------------------------------------------------------\n";
        }
    }
    exit;
}

// 4. HTML EXPORT
if ($format === 'html') {
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Disposition: attachment; filename={$baseFilename}.html");

    $safeTitle = htmlspecialchars($siteTitle);
    $safeCat = htmlspecialchars(str_replace('_', ' ', $catLabel));
    $safeDate = date('d M Y, h:i A');
    $total = count($rows);

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$safeTitle} — {$safeCat} Export</title>
<style>
  body { font-family: system-ui, -apple-system, sans-serif; background: #060812; color: #f8fafc; margin: 0; padding: 24px; }
  .wrap { max-width: 1120px; margin: 0 auto; }
  .header { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.14); border-radius: 20px; padding: 20px 24px; margin-bottom: 20px; }
  h1 { margin: 0 0 6px; font-size: 22px; color: #22d3ee; }
  .meta { font-size: 13px; color: #94a3b8; }
  table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.03); border-radius: 16px; overflow: hidden; }
  th, td { padding: 12px 14px; text-align: left; border-bottom: 1px solid rgba(255,255,255,0.08); font-size: 13px; vertical-align: top; }
  th { background: rgba(34,211,238,0.12); color: #22d3ee; font-weight: 600; }
  a { color: #38bdf8; text-decoration: none; word-break: break-all; }
  a:hover { text-decoration: underline; }
  .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; background: rgba(168,85,247,0.2); color: #e9d5ff; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>{$safeTitle} — Export Report</h1>
    <div class="meta">Category: <strong>{$safeCat}</strong> • Total Items: <strong>{$total}</strong> • Generated: {$safeDate}</div>
  </div>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Category</th>
        <th>Title</th>
        <th>URL / Handle</th>
        <th>Linked Account</th>
        <th>Status / Visibility</th>
        <th>Notes</th>
      </tr>
    </thead>
    <tbody>
HTML;

    foreach ($rows as $i => $r) {
        $n = $i + 1;
        $c = htmlspecialchars($r['category']);
        $t = htmlspecialchars($r['title']);
        $u = htmlspecialchars($r['handle_or_url']);
        $linkHtml = preg_match('#^https?://#i', $r['handle_or_url']) ? "<a href=\"{$u}\" target=\"_blank\">{$u}</a>" : $u;
        $la = htmlspecialchars($r['linked_account'] ?? '—');
        $st = htmlspecialchars($r['account_status'] . ' / ' . ucfirst($r['visibility']));
        $nt = htmlspecialchars($r['notes'] ?? '—');
        echo "<tr><td>{$n}</td><td><span class=\"badge\">{$c}</span></td><td><strong>{$t}</strong></td><td>{$linkHtml}</td><td>{$la}</td><td>{$st}</td><td>{$nt}</td></tr>\n";
    }

    echo "</tbody></table></div></body></html>";
    exit;
}

// 5. SIMPLE, MINIMAL & CLEAN EDITORIAL PDF TEMPLATE
if ($format === 'pdf') {
    class CleanVaultPDF {
        private array $pages = [];
        private array $pageLinks = [];
        private int $currentPage = -1;
        private string $siteTitle;
        private string $catDisplay;
        private string $visDisplay;
        private string $genDate;
        private int $totalCount;

        // A4 Portrait (595.28 x 841.89 pt)
        private float $w = 595.28;
        private float $h = 841.89;
        private float $margin = 44.0;
        public float $y = 795.0;

        public function __construct(string $siteTitle, string $catDisplay, string $visDisplay, int $totalCount) {
            $this->siteTitle  = $siteTitle;
            $this->catDisplay = $catDisplay;
            $this->visDisplay = $visDisplay;
            $this->totalCount = $totalCount;
            $this->genDate    = date('d M Y, h:i A');
        }

        private function esc(string $text): string {
            $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($ascii === false) {
                $ascii = preg_replace('/[^\x20-\x7E]/', '', $text);
            }
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
        }

        private function rgb(array $c): string {
            return sprintf("%.3f %.3f %.3f", $c[0] / 255, $c[1] / 255, $c[2] / 255);
        }

        private function out(string $cmd): void {
            $this->pages[$this->currentPage] .= $cmd . "\n";
        }

        public function rect(float $x, float $y, float $w, float $h, array $fill): void {
            $this->out($this->rgb($fill) . sprintf(" rg %.2f %.2f %.2f %.2f re f", $x, $y, $w, $h));
        }

        public function line(float $x1, float $y1, float $x2, float $y2, array $color, float $lw = 0.6): void {
            $this->out(sprintf("%.2f w %s RG %.2f %.2f m %.2f %.2f l S", $lw, $this->rgb($color), $x1, $y1, $x2, $y2));
        }

        public function text(float $x, float $y, string $str, float $size = 10.0, string $font = 'F1', array $color = [17, 24, 39]): void {
            $safe = $this->esc($str);
            $this->out("BT /{$font} {$size} Tf " . $this->rgb($color) . sprintf(" rg %.2f %.2f Td (%s) Tj ET", $x, $y, $safe));
        }

        public function textRight(float $rightX, float $y, string $str, float $size = 9.0, string $font = 'F1', array $color = [107, 114, 128]): void {
            $approxWidth = strlen($this->esc($str)) * ($size * 0.50);
            $this->text(max($this->margin, $rightX - $approxWidth), $y, $str, $size, $font, $color);
        }

        public function addLink(float $x, float $y, float $w, float $h, string $uri): void {
            if (!preg_match('#^https?://#i', $uri)) return;
            $this->pageLinks[$this->currentPage][] = [
                'rect' => [$x, $y, $x + $w, $y + $h],
                'uri'  => $uri
            ];
        }

        public function newPage(bool $isFirst = false): void {
            $this->currentPage++;
            $this->pages[$this->currentPage] = "";
            $this->pageLinks[$this->currentPage] = [];

            $usableW = $this->w - ($this->margin * 2);

            if ($isFirst) {
                $topY = $this->h - 52.0;
                // Clean Minimalist Title & Subtitle
                $this->text($this->margin, $topY, $this->siteTitle, 20, 'F2', [15, 23, 42]);
                $this->text($this->margin, $topY - 17, "Account Backup & Recovery Directory", 9.5, 'F1', [100, 116, 139]);

                // Right-aligned clean metadata
                $this->textRight($this->w - $this->margin, $topY + 2, $this->catDisplay . "  •  " . $this->totalCount . " Accounts", 9.5, 'F2', [14, 116, 144]);
                $this->textRight($this->w - $this->margin, $topY - 14, "Visibility: " . ucfirst($this->visDisplay) . "  |  " . $this->genDate, 8.2, 'F1', [100, 116, 139]);

                // Sleek dual accent underline
                $lineY = $topY - 28.0;
                $this->rect($this->margin, $lineY, 90, 2.0, [6, 182, 212]);
                $this->line($this->margin + 90, $lineY + 1, $this->margin + $usableW, $lineY + 1, [226, 232, 240], 0.75);

                $this->y = $lineY - 22.0;
            } else {
                $topY = $this->h - 42.0;
                $this->text($this->margin, $topY, $this->siteTitle . " — " . $this->catDisplay, 9.5, 'F2', [100, 116, 139]);
                $this->textRight($this->w - $this->margin, $topY, $this->genDate, 8.5, 'F1', [148, 163, 184]);
                $this->line($this->margin, $topY - 10, $this->margin + $usableW, $topY - 10, [226, 232, 240], 0.6);
                $this->y = $topY - 26.0;
            }
        }

        public function drawCategorySection(string $catName, int $count): void {
            if ($this->y - 58.0 < 56.0) {
                $this->newPage(false);
            }
            $usableW = $this->w - ($this->margin * 2);
            $this->y -= 4.0;
            $this->text($this->margin, $this->y, strtoupper($catName) . "  (" . $count . ")", 9.5, 'F2', [14, 116, 144]);
            $this->line($this->margin, $this->y - 6, $this->margin + $usableW, $this->y - 6, [203, 213, 225], 0.8);
            $this->y -= 20.0;
        }

        public function drawItem(int $num, array $r): void {
            $hasLinked = !empty($r['linked_account']);
            $hasNotes  = !empty($r['notes']);

            $itemH = 34.0 + ($hasNotes ? 12.0 : 0.0);

            if ($this->y - $itemH < 52.0) {
                $this->newPage(false);
            }

            $usableW = $this->w - ($this->margin * 2);
            $rightX  = $this->w - $this->margin;

            // Line 1: Number + Bold Title (Left) & Status/Visibility Tag (Right)
            $titleStr = $num . ".  " . substr($r['title'], 0, 58);
            $this->text($this->margin, $this->y, $titleStr, 10.5, 'F2', [15, 23, 42]);

            $tags = [];
            if (!empty($r['is_pinned'])) $tags[] = "Pinned";
            if ($r['account_status'] !== 'Active') $tags[] = $r['account_status'];
            $tags[] = ucfirst($r['visibility']);
            $tagText = implode("  •  ", $tags);

            $tagColor = $r['account_status'] === 'Locked' ? [220, 38, 38]
                      : ($r['visibility'] === 'private' ? [126, 34, 206] : [100, 116, 139]);
            $this->textRight($rightX, $this->y, $tagText, 8.2, 'F1', $tagColor);

            // Line 2: Clickable Link / Handle (Left) & Linked Email/ID (Right)
            $line2Y = $this->y - 14.0;
            $urlDisplay = substr($r['handle_or_url'], 0, 62);
            $this->text($this->margin + 16, $line2Y, $urlDisplay, 9.0, 'F1', [2, 132, 199]);

            if (preg_match('#^https?://#i', $r['handle_or_url'])) {
                $linkW = min(310.0, strlen($urlDisplay) * 4.8);
                $this->addLink($this->margin + 16, $line2Y - 2, $linkW, 12, $r['handle_or_url']);
            }

            if ($hasLinked) {
                $linkedText = "ID: " . substr($r['linked_account'], 0, 34);
                $this->textRight($rightX, $line2Y, $linkedText, 8.2, 'F1', [71, 85, 105]);
            }

            // Line 3: Optional Clean Note
            $nextY = $line2Y - 12.0;
            if ($hasNotes) {
                $cleanNote = substr(preg_replace('/\s+/', ' ', $r['notes']), 0, 86);
                $this->text($this->margin + 16, $nextY, $cleanNote, 8.2, 'F1', [100, 116, 139]);
                $nextY -= 12.0;
            }

            // Hairline subtle separator
            $this->line($this->margin + 16, $nextY + 3, $rightX, $nextY + 3, [241, 245, 249], 0.6);
            $this->y = $nextY - 8.0;
        }

        public function render(): string {
            $totalPages = count($this->pages);
            $objects = [];
            $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
            $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
            $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

            $pageObjIds = [];
            $nextId = 5;

            for ($p = 0; $p < $totalPages; $p++) {
                $this->currentPage = $p;
                $footY = 28.0;
                $usableW = $this->w - ($this->margin * 2);

                $this->line($this->margin, $footY + 12, $this->margin + $usableW, $footY + 12, [226, 232, 240], 0.6);
                $this->text($this->margin, $footY, $this->siteTitle . "  •  Account Recovery Backup", 8.0, 'F1', [148, 163, 184]);
                $this->textRight($this->w - $this->margin, $footY, "Page " . ($p + 1) . " of " . $totalPages, 8.0, 'F1', [100, 116, 139]);

                $stream = $this->pages[$p];
                $pageId = $nextId++;
                $contentId = $nextId++;
                $pageObjIds[] = "{$pageId} 0 R";

                $annotRefs = [];
                foreach ($this->pageLinks[$p] as $lnk) {
                    $annotId = $nextId++;
                    $annotRefs[] = "{$annotId} 0 R";
                    $r = $lnk['rect'];
                    $uriEsc = $this->esc($lnk['uri']);
                    $objects[$annotId] = sprintf(
                        "<< /Type /Annot /Subtype /Link /Rect [%.2f %.2f %.2f %.2f] /Border [0 0 0] /A << /Type /Action /S /URI /URI (%s) >> >>",
                        $r[0], $r[1], $r[2], $r[3], $uriEsc
                    );
                }

                $annotStr = !empty($annotRefs) ? "/Annots [ " . implode(' ', $annotRefs) . " ]" : "";
                $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> {$annotStr} /Contents {$contentId} 0 R >>";
                $len = strlen($stream);
                $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}\nendstream";
            }

            $kidsStr = implode(' ', $pageObjIds);
            $objects[2] = "<< /Type /Pages /Kids [ {$kidsStr} ] /Count {$totalPages} >>";
            ksort($objects);

            $pdf = "%PDF-1.4\n";
            $offsets = [0];
            foreach ($objects as $id => $body) {
                $offsets[$id] = strlen($pdf);
                $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
            }

            $xrefPos = strlen($pdf);
            $maxObj = max(array_keys($objects));
            $pdf .= "xref\n0 " . ($maxObj + 1) . "\n";
            $pdf .= "0000000000 65535 f \n";
            for ($i = 1; $i <= $maxObj; $i++) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
            }
            $pdf .= "trailer\n<< /Size " . ($maxObj + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

            return $pdf;
        }
    }

    $pdfDoc = new CleanVaultPDF(
        $siteTitle,
        str_replace('_', ' ', $catLabel),
        $visibilityFilter,
        count($rows)
    );

    $pdfDoc->newPage(true);

    if (empty($rows)) {
        $pdfDoc->text(44, $pdfDoc->y - 16, "No accounts found for this category or filter.", 10, 'F1', [100, 116, 139]);
    } else {
        // Group items cleanly by Category
        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r['category']][] = $r;
        }

        $counter = 1;
        foreach ($grouped as $catName => $catItems) {
            $pdfDoc->drawCategorySection($catName, count($catItems));
            foreach ($catItems as $item) {
                $pdfDoc->drawItem($counter++, $item);
            }
        }
    }

    $binaryPdf = $pdfDoc->render();
    header('Content-Type: application/pdf');
    header("Content-Disposition: attachment; filename={$baseFilename}.pdf");
    header('Content-Length: ' . strlen($binaryPdf));
    echo $binaryPdf;
    exit;
}
