<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Text;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpWord\Element\ListItem;

class DocumentParsing extends Controller
{
    public function showForm()
    {
        return view('upload-doc');
    }

    /*public function parse(Request $request)
    {


        $request->validate([
            'doc_file' => 'required|file|mimes:docx',
        ]);

// Step 1: Move uploaded file
        $filename = uniqid() . '.docx';
        $request->file('doc_file')->move(storage_path('app/temp'), $filename);
        $filePath = storage_path('app/temp/' . $filename);

        if (!file_exists($filePath)) {
            return response()->json(['error' => '❌ File not found at: ' . $filePath], 404);
        }

// Step 2: Load DOCX
        try {
            $phpWord = \PhpOffice\PhpWord\IOFactory::load($filePath);
        } catch (\Exception $e) {
            return response()->json(['error' => '❌ Error loading .docx: ' . $e->getMessage()], 500);
        }

// Step 3: Generate HTML from font styles
        $html = '';

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof Text) {
                    $text = $element->getText();
                    $style = $element->getFontStyle();
                    $fontSize = $style ? $style->getSize() : null;

                    $html .= $this->formatByFontSize($text, $fontSize);
                } elseif ($element instanceof TextRun) {
                    foreach ($element->getElements() as $subElement) {
                        if ($subElement instanceof Text) {
                            $text = $subElement->getText();
                            $style = $subElement->getFontStyle();
                            $fontSize = $style ? $style->getSize() : null;

                            $html .= $this->formatByFontSize($text, $fontSize);
                        }
                    }
                } elseif ($element instanceof ListItem) {
                    $html .= '<li>' . e($element->getText()) . '</li>';
                }
            }
        }

        print_r($html);die;

// Step 4: Build OpenAI prompt
        $prompt = <<<EOT
You are a document parser converting a Word DOCX article into structured JSON data for WordPress. The output format must be:

{
  "meta_title": "string",
  "meta_slug": "string",
  "meta_description": "string",
  "article_title": "string",
  "article_description": "string",
  "article_points": {"","",""},
  "article_body": [
    {
      "subheading": "string",
      "description": "string",
      "points": { //optional
           "heading_name1" : "description1" //optional
            "heading_name2" : "description2" //optional
            "heading_name3" : "description3" //optional
        }
    }
    {
      "subheading": "string",
      "description": "string",
      "points": { //optional
           "heading_name1" : "description1" //optional
            "heading_name2" : "description2" //optional
            "heading_name3" : "description3" //optional
        }
    }
  ],
  "byline": "string"
}

Instructions:
- Skip first page.
- Use the boxed text above "START OF ARTICLE" on page 2 to extract:
  - meta_title (blue text),
  - meta_slug (green text),
  - meta_description (gray text).
- After "START OF ARTICLE":
  - First line is article_title (main heading).
  - Skip the image.
  - Next paragraph(s) is article_description (intro paragraph before subheadings).
- Each section in article_body must include:
  - subheading
  - description
  - bullet/numbered points (if any) under description as array in "points" and if bullets have heading and its description then include it like above key structure "points" mentioned.
- Include one key as "byline" and then add the complete paragraph content under its value.
- Please don't skip any content/description/bullets/points/numbers/subheading/.
- If there are the bullets/points who have multiple headings and its description then make the key as the point title and its value as its description if has only points then only make the points in the object.
- Make sure to get all the bullets in the separate key as "points", if you find it in sub heading content/description or article content/description

Here is the HTML content:
"""{$html}"""
EOT;

// Step 5: Send to OpenAI
        $response = Http::withToken(env('OPENAI_API_KEY'))->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a document parser and formatter.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.2
        ]);

        if (!$response->ok()) {
            return response()->json(['error' => '❌ OpenAI API error: ' . $response->body()], 500);
        }

        $parsedJson = $response->json()['choices'][0]['message']['content'];
        $parsedData = json_decode($parsedJson, true);

        if (!$parsedData || !isset($parsedData['meta_title'])) {
            return response()->json(['error' => '❌ Invalid structure returned by OpenAI.'], 422);
        }

        return response()->json($parsedData);

    }*/

    public function parse(Request $request)
    {

        $request->validate([
            'doc_file' => 'required|file|mimes:docx',
        ]);

        // Step 1: Move uploaded file
        $filename = uniqid() . '.docx';
        $request->file('doc_file')->move(storage_path('app/temp'), $filename);
        $filePath = storage_path('app/temp/' . $filename);

        if (!file_exists($filePath)) {
            return response()->json(['error' => '❌ File not found at: ' . $filePath], 404);
        }

        // Step 2: Load DOCX
        try {
            $phpWord = IOFactory::load($filePath);
        } catch (\Exception $e) {
            return response()->json(['error' => '❌ Error loading .docx: ' . $e->getMessage()], 500);
        }

        // Step 3: Parse by custom ## tags
        $parsed = [
            'main_heading'  => '',
            'main_content'  => '',
            'by_line'       => '',
            'sub_sections'  => []
        ];

        $currentTag = null;
        $subTemp = [];

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof TextRun) {
                    foreach ($element->getElements() as $subElement) {
                        if ($subElement instanceof Text) {
                            $textContent = trim($subElement->getText());

                            // Detect ##tag
                            if (str_starts_with(strtolower($textContent), '##')) {
                                switch (strtolower($textContent)) {
                                    case '##main heading':
                                        $currentTag = 'main_heading';
                                        break;
                                    case '##main content':
                                        $currentTag = 'main_content';
                                        break;
                                    case '##sub heading':
                                        $currentTag = 'sub_heading';
                                        break;
                                    case '##sub content':
                                        $currentTag = 'sub_content';
                                        break;
                                    case '##by line':
                                        $currentTag = 'by_line';
                                        break;
                                    default:
                                        $currentTag = null;
                                }
                            } elseif ($currentTag) {
                                // 💡 Main parsing logic based on tag
                                if ($currentTag === 'sub_heading') {
                                    $subTemp = []; // Start new block
                                    $subTemp['heading'] = $textContent;
                                } elseif ($currentTag === 'sub_content') {
                                    $subTemp['content'] = ($subTemp['content'] ?? '') . '<p>' . $textContent . '</p>';

                                    // ✅ Save if both heading + content present
                                    if (isset($subTemp['heading']) && isset($subTemp['content'])) {
                                        $parsed['sub_sections'][] = $subTemp;
                                        $subTemp = []; // Reset
                                    }
                                } elseif ($currentTag === 'main_heading') {
                                    $parsed['main_heading'] = $textContent;
                                } elseif ($currentTag === 'main_content') {
                                    $parsed['main_content'] .= '<p>' . $textContent . '</p>';
                                } elseif ($currentTag === 'by_line') {
                                    $parsed['by_line'] = $textContent;
                                }
                            }
                        }
                    }
                }
            }
        }

        return view('parsed-html', ['data' => $parsed]);

    }

    private function formatByFontSize($text, $fontSize)
    {
        if (!$text || trim($text) === '') return '';

        if ($fontSize >= 16) {
            return "<h1>" . e($text) . "</h1>\n";
        } elseif ($fontSize >= 14) {
            return "<h2>" . e($text) . "</h2>\n";
        } elseif ($fontSize >= 13) {
            return "<h3>" . e($text) . "</h3>\n";
        } elseif ($fontSize >= 12) {
            return "<p>" . e($text) . "</p>\n";
        } else {
            return "<span>" . e($text) . "</span>\n";
        }
    }

    public function sendDocToChatGPT(Request $request)
    {
        $request->validate([
            'doc_file' => 'required|file|mimes:docx',
        ]);

        $apiKey = env('OPENAI_API_KEY');
        $assistantId = env('OPENAI_ASSISTANT_ID');

        // Step 1: Store the file
        $filename = uniqid() . '.docx';
        $file = $request->file('doc_file')->move(storage_path('app/temp'), $filename);
        $fullPath = storage_path('app/temp/' . $filename);

        if (!file_exists($fullPath)) {
            return response()->json(['error' => '❌ File not found: ' . $fullPath], 404);
        }

        // Step 2: Upload to OpenAI
        $upload = Http::withHeaders([
            'Authorization' => "Bearer $apiKey",
        ])->attach(
            'file', file_get_contents($fullPath), $filename
        )->post('https://api.openai.com/v1/files', [
            'purpose' => 'assistants'
        ]);

        if (!$upload->ok()) {
            return response()->json(['error' => '❌ File upload failed: ' . $upload->body()], 500);
        }

        $fileId = $upload->json()['id'];

        // Step 3: Create thread
        $thread = Http::withHeaders([
            'Authorization' => "Bearer $apiKey",
            'OpenAI-Beta' => 'assistants=v2',
            'Content-Type' => 'application/json'
        ])->post('https://api.openai.com/v1/threads');

        if (!$thread->ok()) {
            return response()->json(['error' => '❌ Thread creation failed: ' . $thread->body()], 500);
        }

        $threadId = $thread->json()['id'];

        // Step 4: Send a message with text instruction and attach the file
        $instruction = <<<EOT
You are a document parser converting a Word DOCX article into structured JSON data for WordPress. The output format must be:

{
  "meta_title": "string",
  "meta_slug": "string",
  "meta_description": "string",
  "article_title": "string",
  "article_description": "string",
  "article_points": ["point1", "point2", "..."],
  "article_body": [
    {
      "subheading": "string",
      "description": "string",
      "points": {
        "heading1": "description1",
        "heading2": "description2"
      }
    }
  ],
  "byline": "string"
}

STRICT INSTRUCTIONS:
1. Process ALL sections in the document - DO NOT SKIP ANY CONTENT
2. For each section in article_body:
   - MUST include the subheading
   - MUST include the full description text
   - MUST include ALL bullet/numbered points if present (as "points")
   - If no points exist, include "points": {}
3. Special handling:
   - First page: Skip entirely
   - Page 2: Extract meta fields from colored boxes
   - After "START OF ARTICLE":
     - First line = article_title
     - Skip any images
     - Next paragraph(s) = article_description
4. Article body:
   - Process EVERY subheading and its content
   - Include ALL subsections (typically 6 in these documents)
   - Preserve all original text - DO NOT SUMMARIZE or SHORTEN
5. Bottom of article:
   - Include the byline exactly as written

VERIFICATION:
- Count the subsections - there should be 6 in the output
- Check that no content between subsections is missing
- Ensure all bullet points are included
EOT;

        $message = Http::withHeaders([
            'Authorization' => "Bearer $apiKey",
            'OpenAI-Beta' => 'assistants=v2',
            'Content-Type' => 'application/json'
        ])->post("https://api.openai.com/v1/threads/{$threadId}/messages", [
            'role' => 'user',
            'content' => [
                ['type' => 'text', 'text' => $instruction]
            ],
            'attachments' => [
                [
                    'file_id' => $fileId,
                    'tools' => [['type' => 'file_search']]
                ]
            ]
        ]);

        if (!$message->ok()) {
            return response()->json(['error' => '❌ Message send failed: ' . $message->body()], 500);
        }

        // Step 5: Run assistant
        $run = Http::withHeaders([
            'Authorization' => "Bearer $apiKey",
            'OpenAI-Beta' => 'assistants=v2',
            'Content-Type' => 'application/json'
        ])->post("https://api.openai.com/v1/threads/{$threadId}/runs", [
            'assistant_id' => $assistantId
        ]);

        if (!$run->ok()) {
            return response()->json(['error' => '❌ Run creation failed: ' . $run->body()], 500);
        }

        $runId = $run->json()['id'];

        // Rest of your polling and response handling code remains the same...
        // Step 6: Poll until completed
        $tries = 0;
        do {
            sleep(2);
            $statusResp = Http::withHeaders([
                'Authorization' => "Bearer $apiKey",
                'OpenAI-Beta' => 'assistants=v2',
            ])->get("https://api.openai.com/v1/threads/{$threadId}/runs/{$runId}");

            $status = $statusResp->json()['status'];
            $tries++;
        } while ($status !== 'completed' && $tries < 15);

        if ($status !== 'completed') {
            return response()->json(['error' => '❌ Run did not complete.'], 500);
        }

        // Step 7: Retrieve result
        $finalMsg = Http::withHeaders([
            'Authorization' => "Bearer $apiKey",
            'OpenAI-Beta' => 'assistants=v2',
        ])->get("https://api.openai.com/v1/threads/{$threadId}/messages");

        if (!$finalMsg->ok()) {
            return response()->json(['error' => '❌ Could not fetch assistant response.'], 500);
        }

        $text = $finalMsg->json()['data'][0]['content'][0]['text']['value'] ?? null;

        echo '<pre>';
        print_r($text);die;

        $json = json_decode($text, true);
        if (!$json) {
            return response()->json(['error' => '❌ Failed to parse JSON.', 'raw' => $text], 500);
        }

        return view('parsed-html', ['data' => $json]);
    }






}


















