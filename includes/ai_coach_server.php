<?php
// learner/ai_coach_server.php

function ai_coach_callAiJson(string $prompt): string
{
  // .env kullanmıyorsan bile getenv ile okur
  $apiKey = $_ENV['GEMINI_API_KEY'] ?? getenv('GEMINI_API_KEY');
  if (!$apiKey) {
    throw new Exception("GEMINI_API_KEY missing (env/getenv).");
  }

  // Model ismi gerekirse değiştir
  $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($apiKey);

  error_log("AI_COACH: GEMINI CALL START key_present=yes");

  $payload = [
    "contents" => [[
      "role" => "user",
      "parts" => [[ "text" => $prompt ]]
    ]],
    "generationConfig" => [
      "temperature" => 0.7,
      "maxOutputTokens" => 1200
    ]
  ];

  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    CURLOPT_TIMEOUT => 25
  ]);

  $res = curl_exec($ch);
  if ($res === false) {
    $err = curl_error($ch);
    curl_close($ch);
    throw new Exception("Gemini curl error: " . $err);
  }

  $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  if ($http < 200 || $http >= 300) {
    throw new Exception("Gemini HTTP $http: " . mb_substr($res, 0, 500));
  }

  $json = json_decode($res, true);
  $text = $json["candidates"][0]["content"]["parts"][0]["text"] ?? "";

  if (trim($text) === "") {
    throw new Exception("Gemini returned empty text. Raw=" . mb_substr($res, 0, 500));
  }

  return $text;
}

/**
 * Gemini bazen ```json ... ``` döndürüyor.
 * Onu temizleyip json_decode eder.
 */
function ai_coach_parseAiJson(string $raw): array
{
  $s = trim($raw);

  // code fence temizle
  if (str_starts_with($s, "```")) {
    $s = preg_replace('/^```[a-zA-Z]*\s*/', '', $s);
    $s = preg_replace('/\s*```$/', '', $s);
    $s = trim($s);
  }

  // JSON objeyi yakalamaya çalış
  $first = strpos($s, "{");
  $last  = strrpos($s, "}");
  if ($first !== false && $last !== false && $last > $first) {
    $s = substr($s, $first, $last - $first + 1);
  }

  $data = json_decode($s, true);
  if (!is_array($data)) {
    throw new Exception("AI JSON parse failed. Raw snippet=" . mb_substr($raw, 0, 400));
  }
  return $data;
}

/**
 * URL boş gelirse, otomatik arama URL'i üret.
 */
function ai_coach_fallbackUrl(string $kind, string $level, string $category, string $title): string
{
  $q = trim($level . " " . $category . " " . $title);

  $kind = strtoupper($kind);
  if ($kind === "VIDEO") {
    $q = trim($q . " video");
    return "https://www.youtube.com/results?search_query=" . urlencode($q);
  }

  if ($kind === "QUIZ" || $kind === "PRACTICE") {
    $q = trim($q . " quiz practice");
    return "https://www.google.com/search?q=" . urlencode($q);
  }

  if ($kind === "ARTICLE") {
    $q = trim($q . " explanation article");
    return "https://www.google.com/search?q=" . urlencode($q);
  }

  // EXAM / TASK
  $q = trim($q . " exam tasks");
  return "https://www.google.com/search?q=" . urlencode($q);
}
