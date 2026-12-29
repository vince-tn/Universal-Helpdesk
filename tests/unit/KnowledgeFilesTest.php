<?php

use App\Libraries\DocumentText;
use App\Libraries\KnowledgeFiles;
use CodeIgniter\Test\CIUnitTestCase;

final class KnowledgeFilesTest extends CIUnitTestCase
{
    private array $temp = [];

    protected function tearDown(): void
    {
        foreach ($this->temp as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    private function tempFile(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kb');
        file_put_contents($path, $bytes);
        $this->temp[] = $path;

        return $path;
    }

    public function testWordXmlBecomesParagraphs(): void
    {
        $xml = '<w:document><w:body>'
            . '<w:p><w:r><w:t>Leave policy</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t xml:space="preserve">Apply </w:t></w:r><w:r><w:t>5 days ahead &amp; tell your lead.</w:t></w:r></w:p>'
            . '<w:p><w:r><w:t>Line one</w:t><w:br/><w:t>Line two</w:t></w:r></w:p>'
            . '</w:body></w:document>';

        $this->assertSame("Leave policy\nApply 5 days ahead & tell your lead.\nLine one\nLine two", DocumentText::docxXmlToText($xml));
    }

    public function testSpreadsheetRowsUseSharedStrings(): void
    {
        $shared = DocumentText::sharedStrings(
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Name</t></si><si><r><t>Sick </t></r><r><t>leave</t></r></si></sst>'
        );

        $this->assertSame(['Name', 'Sick leave'], $shared);

        $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="inlineStr"><is><t>Days</t></is></c></row>'
            . '<row r="2"><c r="A2" t="s"><v>1</v></c><c r="B2"><v>10</v></c></row>'
            . '<row r="3"></row>'
            . '</sheetData></worksheet>';

        $this->assertSame("Name\tDays\nSick leave\t10", DocumentText::sheetXmlToText($sheet, $shared));
    }

    public function testCleanTidiesWhitespaceAndControlCharacters(): void
    {
        $this->assertSame("One two\n\nThree", DocumentText::clean("  One \t two\r\n\r\n\r\n\x07Three  "));
        $this->assertSame('', DocumentText::clean("\n\n  \n"));
    }

    public function testChunksStayUnderTheSizeAndKeepEverything(): void
    {
        $paragraphs = [];
        for ($i = 1; $i <= 12; $i++) {
            $paragraphs[] = 'Paragraph ' . $i . ' ' . str_repeat('word ', 30);
        }
        $text = implode("\n\n", $paragraphs);

        $chunks = KnowledgeFiles::chunks($text, 400);

        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(400, mb_strlen($chunk));
        }
        $this->assertStringContainsString('Paragraph 1 ', $chunks[0]);
        $this->assertStringContainsString('Paragraph 12 ', end($chunks));
    }

    public function testLongParagraphsAreSplitAndChunksAreCapped(): void
    {
        $long = str_repeat('This is one sentence about the VPN. ', 100);

        $chunks = KnowledgeFiles::chunks($long, 300);
        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(300, mb_strlen($chunk));
        }

        $this->assertCount(3, KnowledgeFiles::chunks(str_repeat("Short paragraph here.\n\n", 400), 100, 3));
        $this->assertSame([], KnowledgeFiles::chunks("  \n\n "));
    }

    public function testRuleLinesDropBulletsAndNoise(): void
    {
        $text = "Rules\n- Never promise a delivery date.\n2. Always ask for the employee ID first.\n  * Do not share salary figures \n---\n12\n";

        $this->assertSame([
            'Never promise a delivery date.',
            'Always ask for the employee ID first.',
            'Do not share salary figures',
        ], KnowledgeFiles::ruleLines($text));
    }

    public function testLongRulesAreSplitAndCapped(): void
    {
        $line  = str_repeat('Keep answers short and polite. ', 30);
        $rules = KnowledgeFiles::ruleLines($line);

        $this->assertGreaterThan(1, count($rules));
        foreach ($rules as $rule) {
            $this->assertLessThanOrEqual(300, mb_strlen($rule));
        }

        $many = implode("\n", array_map(static fn ($i) => 'Rule number ' . $i . ' for the team', range(1, 100)));
        $this->assertCount(5, KnowledgeFiles::ruleLines($many, 5));
    }

    public function testFilesAreCheckedByTheirContent(): void
    {
        $this->assertNull(KnowledgeFiles::looksValid('pdf', $this->tempFile("%PDF-1.7\n...")));
        $this->assertNotNull(KnowledgeFiles::looksValid('pdf', $this->tempFile('<html>not a pdf</html>')));
        $this->assertNull(KnowledgeFiles::looksValid('docx', $this->tempFile("PK\x03\x04rest")));
        $this->assertNull(KnowledgeFiles::looksValid('txt', $this->tempFile("plain notes\n")));
        $this->assertNotNull(KnowledgeFiles::looksValid('txt', $this->tempFile("bin\0ary")));
        $this->assertNotNull(KnowledgeFiles::looksValid('png', $this->tempFile('not an image')));
        $this->assertNotNull(KnowledgeFiles::looksValid('exe', $this->tempFile('MZ')));

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->assertNull(KnowledgeFiles::looksValid('png', $this->tempFile($png)));
        $this->assertNotNull(KnowledgeFiles::looksValid('jpg', $this->tempFile($png)));
    }

    public function testSharedFilesOpenForAnySignedInUser(): void
    {
        $shared = ['shareable' => 1, 'department_id' => 4];

        $this->assertTrue(KnowledgeFiles::canDownload($shared, ['id' => 9, 'role' => 'requester']));
        $this->assertFalse(KnowledgeFiles::canDownload($shared, null));
        $this->assertTrue(KnowledgeFiles::canDownload(['shareable' => 0, 'department_id' => null], ['id' => 1, 'role' => 'superadmin']));
    }

    public function testAttachedNoteNamesTheFiles(): void
    {
        $this->assertSame('', KnowledgeFiles::attachedNote([]));
        $this->assertSame("\n\nAttached: \"Leave form\". Open the ticket to download.", KnowledgeFiles::attachedNote([['title' => 'Leave form']]));
        $this->assertStringStartsWith("\n\nAttached files: \"A\", \"B\"", KnowledgeFiles::attachedNote([['title' => 'A'], ['title' => 'B']]));
        $this->assertSame('2.0 MB', KnowledgeFiles::sizeLabel(2_097_152));
        $this->assertSame('1 KB', KnowledgeFiles::sizeLabel(10));
    }
}
