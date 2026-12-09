<?php

/**
 * Builds docs/legal/DeviceCare-policies-for-legal-review.docx from the
 * Markdown source, preserving headings, lists and tables.
 *
 * Run: ./bin/php docs/legal/build-docx.php
 */

require __DIR__.'/../../vendor/autoload.php';

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

$source = __DIR__.'/DeviceCare-policies-draft.md';
$target = __DIR__.'/DeviceCare-policies-for-legal-review.docx';

$environment = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false]);
$environment->addExtension(new CommonMarkCoreExtension);
$environment->addExtension(new TableExtension);
$html = (string) (new MarkdownConverter($environment))->convert((string) file_get_contents($source));

$document = new DOMDocument;
libxml_use_internal_errors(true);
$document->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
libxml_clear_errors();
$root = $document->getElementById('root');

function xml(string $text): string
{
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function inlineRuns(DOMNode $node, bool $bold = false, bool $italic = false): string
{
    $xml = '';

    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMText) {
            $text = preg_replace('/[ \t\r\n]+/u', ' ', $child->nodeValue);
            if ($text === '' || $text === null) {
                continue;
            }

            $rPr = ($bold ? '<w:b/>' : '').($italic ? '<w:i/>' : '');
            $xml .= '<w:r>'.($rPr === '' ? '' : '<w:rPr>'.$rPr.'</w:rPr>')
                .'<w:t xml:space="preserve">'.xml($text).'</w:t></w:r>';

            continue;
        }

        if (! $child instanceof DOMElement) {
            continue;
        }

        $tag = strtolower($child->tagName);

        if ($tag === 'br') {
            $xml .= '<w:r><w:br/></w:r>';

            continue;
        }

        $xml .= inlineRuns(
            $child,
            $bold || in_array($tag, ['strong', 'b'], true),
            $italic || in_array($tag, ['em', 'i'], true),
        );
    }

    return $xml;
}

function paragraph(string $runs, string $style = '', string $extraPPr = ''): string
{
    $pPr = ($style !== '' ? '<w:pStyle w:val="'.$style.'"/>' : '').$extraPPr;

    return '<w:p>'.($pPr === '' ? '' : '<w:pPr>'.$pPr.'</w:pPr>').$runs.'</w:p>';
}

function tableXml(DOMElement $table): string
{
    $rows = [];
    foreach ($table->getElementsByTagName('tr') as $row) {
        $cells = [];
        foreach ($row->childNodes as $cell) {
            if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                $cells[] = $cell;
            }
        }
        if ($cells !== []) {
            $rows[] = $cells;
        }
    }

    if ($rows === []) {
        return '';
    }

    $columns = max(array_map('count', $rows));
    $width = intdiv(9026, max(1, $columns));
    $grid = str_repeat('<w:gridCol w:w="'.$width.'"/>', $columns);

    $body = '';
    foreach ($rows as $rowIndex => $cells) {
        $body .= '<w:tr>';

        foreach ($cells as $cell) {
            $header = strtolower($cell->tagName) === 'th';
            $shade = $header ? '<w:shd w:val="clear" w:color="auto" w:fill="E2E8F0"/>' : '';
            $runs = inlineRuns($cell, $header);
            $content = $runs === ''
                ? '<w:p><w:pPr><w:spacing w:after="0"/></w:pPr></w:p>'
                : paragraph($runs, '', '<w:spacing w:after="0"/>');

            $body .= '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'.$shade.'</w:tcPr>'.$content.'</w:tc>';
        }

        $body .= '</w:tr>';
    }

    $borders = '<w:tblBorders>';
    foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $side) {
        $borders .= '<w:'.$side.' w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>';
    }
    $borders .= '</w:tblBorders>';

    return '<w:tbl><w:tblPr><w:tblStyle w:val="TableGrid"/><w:tblW w:w="9026" w:type="dxa"/>'.$borders
        .'<w:tblLayout w:type="fixed"/><w:tblCellMar><w:top w:w="60" w:type="dxa"/><w:left w:w="80" w:type="dxa"/>'
        .'<w:bottom w:w="60" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar></w:tblPr>'
        .'<w:tblGrid>'.$grid.'</w:tblGrid>'.$body.'</w:tbl>'
        .'<w:p><w:pPr><w:spacing w:after="120"/></w:pPr></w:p>';
}

$blocks = '';
$listCounters = [];

foreach ($root->childNodes as $node) {
    if (! $node instanceof DOMElement) {
        continue;
    }

    $tag = strtolower($node->tagName);

    if (preg_match('/^h([1-3])$/', $tag, $match)) {
        $blocks .= paragraph(strip_tags(inlineRuns($node)) === '' ? '' : inlineRuns($node), 'Heading'.$match[1]);
        $listCounters = [];

        continue;
    }

    if ($tag === 'p') {
        $runs = inlineRuns($node);
        $blocks .= paragraph($runs, '', '<w:spacing w:after="140" w:line="276" w:lineRule="auto"/>');

        continue;
    }

    if ($tag === 'ul' || $tag === 'ol') {
        $index = 0;
        foreach ($node->childNodes as $item) {
            if (! $item instanceof DOMElement || strtolower($item->tagName) !== 'li') {
                continue;
            }
            $index++;
            $prefix = $tag === 'ol' ? $index.'. ' : '• ';
            $runs = '<w:r><w:t xml:space="preserve">'.xml($prefix).'</w:t></w:r>'.inlineRuns($item);
            $blocks .= paragraph($runs, '', '<w:ind w:left="360" w:hanging="180"/><w:spacing w:after="80"/>');
        }

        continue;
    }

    if ($tag === 'table') {
        $blocks .= tableXml($node);

        continue;
    }

    if ($tag === 'blockquote') {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === 'p') {
                $blocks .= paragraph(inlineRuns($child), '', '<w:ind w:left="360"/><w:spacing w:after="120"/>');
            }
        }

        continue;
    }

    if ($tag === 'hr') {
        $blocks .= '<w:p><w:pPr><w:pBdr><w:bottom w:val="single" w:sz="6" w:space="1" w:color="0F766E"/></w:pBdr></w:pPr></w:p>';

        continue;
    }
}

$sectPr = '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
    .'<w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/>'
    .'</w:sectPr>';

$documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
    .'<w:body>'.$blocks.$sectPr.'</w:body></w:document>';

$stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
    .'<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/><w:sz w:val="22"/><w:szCs w:val="22"/></w:rPr></w:rPrDefault>'
    .'<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
    .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
    .'<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
    .'<w:pPr><w:keepNext/><w:spacing w:before="240" w:after="180"/><w:outlineLvl w:val="0"/></w:pPr>'
    .'<w:rPr><w:b/><w:color w:val="0F766E"/><w:sz w:val="40"/><w:szCs w:val="40"/></w:rPr></w:style>'
    .'<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
    .'<w:pPr><w:keepNext/><w:spacing w:before="360" w:after="140"/><w:outlineLvl w:val="1"/></w:pPr>'
    .'<w:rPr><w:b/><w:color w:val="0F766E"/><w:sz w:val="30"/><w:szCs w:val="30"/></w:rPr></w:style>'
    .'<w:style w:type="paragraph" w:styleId="Heading3"><w:name w:val="heading 3"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
    .'<w:pPr><w:keepNext/><w:spacing w:before="240" w:after="100"/><w:outlineLvl w:val="2"/></w:pPr>'
    .'<w:rPr><w:b/><w:color w:val="0F766E"/><w:sz w:val="25"/><w:szCs w:val="25"/></w:rPr></w:style>'
    .'<w:style w:type="table" w:styleId="TableGrid"><w:name w:val="Table Grid"/><w:qFormat/>'
    .'<w:tblPr><w:tblBorders><w:top w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
    .'<w:left w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
    .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
    .'<w:right w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
    .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
    .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/></w:tblBorders></w:tblPr></w:style>'
    .'</w:styles>';

$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    .'<Default Extension="xml" ContentType="application/xml"/>'
    .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
    .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
    .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
    .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
    .'</Types>';

$rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
    .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
    .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
    .'</Relationships>';

$documentRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
    .'</Relationships>';

$core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
    .'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" '
    .'xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
    .'<dc:title>DeviceCare policy pack for legal review</dc:title>'
    .'<dc:subject>Draft for legal review — not legal advice</dc:subject>'
    .'<dc:creator>DeviceCare</dc:creator>'
    .'<dcterms:created xsi:type="dcterms:W3CDTF">'.gmdate('Y-m-d\TH:i:s\Z').'</dcterms:created>'
    .'</cp:coreProperties>';

$app = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" '
    .'xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
    .'<Application>DeviceCare build script</Application><AppVersion>1.0</AppVersion></Properties>';

$zip = new ZipArchive;
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, 'Cannot write '.$target.PHP_EOL);
    exit(1);
}

$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('_rels/.rels', $rootRels);
$zip->addFromString('word/document.xml', $documentXml);
$zip->addFromString('word/styles.xml', $stylesXml);
$zip->addFromString('word/_rels/document.xml.rels', $documentRels);
$zip->addFromString('docProps/core.xml', $core);
$zip->addFromString('docProps/app.xml', $app);
$zip->close();

echo 'Wrote '.$target.' ('.number_format(filesize($target)).' bytes, '.substr_count($documentXml, '<w:tbl>').' tables)'.PHP_EOL;
