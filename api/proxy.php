<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Accept, Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit('Method not allowed'); }
function failRequest(int $code, string $message): never { http_response_code($code); header('Content-Type: text/plain; charset=utf-8'); exit($message); }
function allowedHost(string $host): bool { foreach (ALLOWED_HOSTS as $allowed) if ($host === $allowed || str_ends_with($host, '.' . $allowed)) return true; return false; }
$url = $_GET['url'] ?? '';
if (!is_string($url) || $url === '' || strlen($url) > 2048) failRequest(400, 'URL manquante ou trop longue.');
$p = parse_url($url);
if (!$p || !isset($p['scheme'], $p['host']) || !in_array(strtolower($p['scheme']), ['http','https'], true) || isset($p['user']) || isset($p['pass'])) failRequest(400, 'URL HTTP/HTTPS invalide.');
$host = strtolower(rtrim($p['host'], '.'));
if (!allowedHost($host)) failRequest(403, 'Domaine non autorisé dans api/config.php.');
$ip = gethostbyname($host);
if ($ip === $host || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) failRequest(403, 'Adresse IP privée ou non résolue bloquée.');
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>REQUEST_TIMEOUT,CURLOPT_MAXFILESIZE=>MAX_RESPONSE_BYTES,CURLOPT_RESOLVE=>[$host.':80:'.$ip,$host.':443:'.$ip],CURLOPT_USERAGENT=>'CroxyBrowser/1.0 self-hosted',CURLOPT_HTTPHEADER=>['Accept: text/html,application/xhtml+xml'],CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS]);
$body=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE);$error=curl_error($ch);curl_close($ch);
if ($body===false) failRequest(502,'Erreur réseau : '.$error);
if (strlen($body)>MAX_RESPONSE_BYTES) failRequest(413,'Page trop volumineuse.');
if ($status>=300 && $status<400) failRequest(502,'Redirection bloquée : ouvre la nouvelle adresse manuellement.');
if ($status>=400) failRequest(502,'Le site distant a répondu HTTP '.$status.'.');
if (stripos($type,'text/html')===false) failRequest(415,'Ce prototype affiche uniquement le HTML.');
libxml_use_internal_errors(true);$dom=new DOMDocument('1.0','UTF-8');
if (!$dom->loadHTML('<?xml encoding="utf-8" ?>'.$body,LIBXML_NONET|LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD)) failRequest(502,'HTML illisible.');
$remove=[];foreach(['script','iframe','object','embed','form','input','button','textarea','base'] as $tag) foreach($dom->getElementsByTagName($tag) as $node) $remove[]=$node;
foreach($remove as $node) if($node->parentNode) $node->parentNode->removeChild($node);
foreach($dom->getElementsByTagName('*') as $node){if(!$node instanceof DOMElement)continue;$attrs=[];foreach($node->attributes as $a)$attrs[]=$a->name;foreach($attrs as $a){$v=trim($node->getAttribute($a));if(str_starts_with(strtolower($a),'on')||preg_match('/^javascript:/i',$v))$node->removeAttribute($a);}foreach(['href','src'] as $a)if($node->hasAttribute($a)){ $v=trim($node->getAttribute($a));if($v!==''&&!str_starts_with($v,'#'))$node->removeAttribute($a);}}
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; img-src data:; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'");
echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>body{font:16px/1.55 system-ui,sans-serif;color:#202938;margin:24px;overflow-wrap:anywhere}img{max-width:100%;height:auto}.proxy-note{padding:10px;background:#fff5d8;border:1px solid #eed28a;border-radius:8px;font:13px system-ui}</style></head><body><div class="proxy-note">Aperçu proxy : scripts, formulaires et ressources externes sont désactivés dans cette version.</div>'.$dom->saveHTML().'</body></html>';
