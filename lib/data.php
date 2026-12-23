<?php
/*
 * Catalogue data. The price list is NOT in this (public) repository.
 * It is read once from <subscription>/jpautoparts-data/*.html (the store test file)
 * and stored next to it as parts.sqlite. Upload a newer file there to refresh the prices.
 */
if (!defined('JP')) exit;

function data_dir() { return getenv('JP_DATA') ?: dirname(__DIR__, 2) . '/jpautoparts-data'; }
const MAKES = ['Acura','Alfa Romeo','Aston Martin','Audi','Bentley','BMW','Bugatti','Buick','Cadillac','Chevrolet','Chrysler','Daewoo','Dodge','Eagle','Ferrari','Fiat','Ford','Genesis','Geo','GMC','Honda','Hummer','Hyundai','Infiniti','Isuzu','Jaguar','Jeep','Kia','Lamborghini','Land Rover','Lexus','Lincoln','Lotus','Lucid','Maserati','Maybach','Mazda','Mercedes-Benz','Mercury','MINI','Mitsubishi','Nissan','Oldsmobile','Peugeot','Plymouth','Polestar','Pontiac','Porsche','Ram','Renault','Rivian','Rolls-Royce','Saab','Saturn','Scion','smart','Subaru','Suzuki','Tesla','Toyota','VinFast','Volkswagen','Volvo'];

const CATS = [
  'brakes' => ['Brakes', 'BRAKE|BRK|ROTOR|CALIPER|\bPADS?\b|\bDISC|DRUM|\bSHOES?\b|MASTER CYL|MAS CYL|WHEEL CYL|BENDIX|POWER STOP|RIGHT STOP|CERAMIC'],
  'lighting' => ['Lighting', 'HEAD ?LI?GHT|HEAD ?LAMP|TAIL ?LIGHT|TAIL ?LAMP|\bLAMP|\bBULB|FOG|\bLED\b'],
  'filters' => ['Filters', 'FILTER'],
  'sensors-ignition' => ['Sensors & ignition', 'SENSOR|IGNITION|IGN COIL|\bIGN\b|SPARK|WIRE SET|\bCOIL\b(?!.*SPRING)|^HOL\b(?! BMR)|OXYGEN|\bABS\b|\bMAF\b|WALKER MASS|SWITCH|DISTRIB'],
  'ac-heating' => ['AC & heating', 'COMPRESSOR|CONDENSER|BLOWER|HEATER|EVAP|\bA\/C\b|\bAC\b|\bBMR\b'],
  'wheel-bearings' => ['Wheel bearings & hubs', '\bHUB|BEARING|\bBRG'],
  'suspension' => ['Suspension', '^KYB|SHOCK|STRUT|CONTROL ARM|CTR|CTL|\bARM\b|BALL ?J|\bBJ\b|SWAY|SWY|STABILI|BUSHING|\bBUSH|SPRING|SUSPENSION|S\/?BAR|\bLINK|KNUCKLE'],
  'steering' => ['Steering', 'TIE ?ROD|STEERING|RACK|\bT\/?ROD|INNER|PITMAN|^PS '],
  'alternators-starters' => ['Alternators & starters', 'ALTERNATOR|STARTER|\bALT\b|\bSTR\b|\bSTRT|NEW STA|BATTERY'],
  'drivetrain' => ['Drivetrain', '\bAXLE|\bCV|TRANS|CLUTCH|DIFFER|DRIVE ?SHAFT|U-?JOINT|FLYWHEEL'],
  'exhaust' => ['Exhaust', 'EXHAUST|MUFFLER|CATALYTIC|MANIFOLD|FLEX PIPE|HANGER'],
  'fuel-system' => ['Fuel system', 'FUEL|INJECTOR|THROTTLE|PURGE|CARB|STRAINER|SENDING UNIT'],
  'engine-cooling' => ['Engine & cooling', 'ENGINE|TIMING|PUMP|THERMO?ST|RADIATOR|\bRAD\b|GASKET|MOUNT|\bMT\b|BELT|\bFAN\b|HOSE|COOL|\bOIL\b|PISTON|VALVE|SEAL|PULLEY|TENSIONER|TURBO|W\/P|WATER OUTLET|HEAD BOLT|BALANCE|CAMSHAFT|VVT|RESERVOIR'],
  'body-windows' => ['Body & windows', 'WINDOW|WIND |LIFT SUPPORT|MIRROR|DOOR|HANDLE|WIPER|HOOD|TRUNK|TAILGATE|REGULATOR|LATCH|BUMPER|FENDER|GRILLE|KEYLESS|POWER LIFT'],
  'other' => ['Other parts', ''],
];

/* departments: name, photo, product groups with examples */
const DEPTS = [
  ['Brakes & chassis', 'brakes', ['brakes' => 'Pads, discs, calipers, drums', 'suspension' => 'Struts, shocks, control arms, springs', 'steering' => 'Tie rods, racks, power steering pumps', 'wheel-bearings' => 'Hub assemblies, wheel bearings']],
  ['Engine & drivetrain', 'engine-cooling', ['engine-cooling' => 'Timing, water pumps, thermostats', 'fuel-system' => 'Fuel pumps, injectors, throttle bodies', 'exhaust' => 'Catalytic converters, manifolds, mufflers', 'filters' => 'Oil, air, cabin and fuel filters', 'drivetrain' => 'CV axles, clutches, transmission parts']],
  ['Electrical & lighting', 'lighting', ['alternators-starters' => 'Alternators, starters, batteries', 'sensors-ignition' => 'Oxygen sensors, coils, spark plugs', 'lighting' => 'Headlights, tail lights, fog lights, bulbs']],
  ['Body & climate', 'body-windows', ['body-windows' => 'Window regulators, mirrors, lift supports', 'ac-heating' => 'Compressors, condensers, blower motors', 'other' => 'Everything that fits no other group']],
];

function category_of($desc) {
  foreach (CATS as $slug => [$n, $re]) if ($re !== '' && preg_match("/$re/", $desc)) return $slug;
  return 'other';
}
function dict_hit($text, $list) {
  foreach ($list as $e) if (preg_match('/(?<![A-Z0-9])' . preg_quote($e[0], '/') . '(?![A-Z0-9])/', $text)) return $e;
  return null;
}
function vehicle_of($desc, $x) {
  $d = preg_replace('/([A-Z])(\d{2}-\d{2})\b/', '$1 $2', $desc);
  $p = explode('/', $d); $seg = $p[1] ?? $d;
  if ($h = dict_hit($seg, $x['MODEL_DICT']) ?? dict_hit($d, $x['MODEL_DICT'])) return [$h[1], $h[2]];
  if (!isset($p[1])) return ['', ''];
  $h = dict_hit($seg, $x['MAKE_DICT']) ?? dict_hit($seg, $x['MAKE_ABBR']);
  return [$h[1] ?? '', ''];
}
/* model lists and base64 text blocks inside the store test file */
function source_blocks($file) {
  $s = file_get_contents($file); $o = 0; $seen = [];
  $tag = 'data:application/octet-stream';
  while (($a = strpos($s, $tag, $o)) !== false) {
    $b = strpos($s, 'base64,', $a) + 7; $n = strspn($s, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=', $b); $o = $b + $n;
    $t = base64_decode(substr($s, $b, $n));
    if (str_starts_with($t, 'make,model')) $seen['vehicles'] = $t; elseif (substr_count(substr($t, 0, 300), "\t") > 4) $seen['parts'] = $t;
  }
  foreach (['MODEL_DICT', 'MAKE_DICT', 'MAKE_ABBR'] as $k) {
    $a = strpos($s, "var $k = ["); $b = $a === false ? false : strpos($s, '];', $a);
    $seen[$k] = $b ? (json_decode(substr($s, $a + strlen("var $k = "), $b - $a - strlen("var $k = ") + 1), true) ?: []) : [];
  }
  return $seen;
}
function build_db($src, $out) {
  @set_time_limit(180); @ini_set('memory_limit', '256M');
  $bl = source_blocks($src); if (empty($bl['parts'])) return false;
  $tmp = $out . '.tmp'; @unlink($tmp);
  $db = new PDO('sqlite:' . $tmp); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $db->exec('PRAGMA journal_mode=OFF; PRAGMA synchronous=OFF;
    CREATE TABLE parts(id INTEGER PRIMARY KEY, brand TEXT, pn TEXT, descr TEXT, price INT, yf INT, yt INT, cat TEXT, mk TEXT, md TEXT, hay TEXT);
    CREATE TABLE vehicles(year INT, make TEXT, model TEXT);');
  $db->beginTransaction();
  $q = $db->prepare('INSERT INTO parts(brand,pn,descr,price,yf,yt,cat,mk,md,hay) VALUES(?,?,?,?,?,?,?,?,?,?)');
  foreach (explode("\n", $bl['parts']) as $l) {
    $r = explode("\t", rtrim($l, "\r")); if (count($r) < 4) continue;
    $d = strtoupper(trim($r[2])); [$mk, $md] = vehicle_of($d, $bl); $c = category_of($d);
    $q->execute([trim($r[0]), trim($r[1]), $d, (int) round($r[3] * 100), ($r[4] ?? '') ?: null, ($r[5] ?? '') ?: null, $c, $mk, $md,
      strtoupper("$r[0] $r[1] " . preg_replace('/[^A-Za-z0-9]/', '', $r[1]) . " $d $mk $md " . CATS[$c][0])]);
  }
  $names = array_combine(array_map('strtoupper', MAKES), MAKES); $done = [];
  $q = $db->prepare('INSERT INTO vehicles VALUES(?,?,?)');
  foreach (explode("\n", $bl['vehicles'] ?? '') as $l) {
    $r = str_getcsv($l, ',', '"', ''); $m = $names[strtoupper($r[0] ?? '')] ?? null; $k = strtoupper(($r[2] ?? '') . "|$m|" . ($r[1] ?? ''));
    if (!$m || count($r) < 3 || isset($done[$k])) continue;
    $done[$k] = 1; $q->execute([(int) $r[2], $m, $r[1]]);
  }
  $db->exec('CREATE INDEX d ON vehicles(year,make); CREATE INDEX a ON parts(cat); CREATE INDEX b ON parts(mk,md); CREATE INDEX c ON parts(brand,pn);');
  $db->commit(); $db = null;
  return rename($tmp, $out);
}
function db() {
  static $db = false; if ($db !== false) return $db;
  $dir = data_dir(); $out = "$dir/parts.sqlite";
  $src = glob("$dir/*.html") ?: []; usort($src, fn($a, $b) => filemtime($b) - filemtime($a));
  if ($src && (!is_file($out) || filemtime($out) < filemtime($src[0]))) {
    $lock = fopen("$dir/import.lock", 'c');
    if ($lock && flock($lock, LOCK_EX)) {
      clearstatcache();
      if (!is_file($out) || filemtime($out) < filemtime($src[0])) try { build_db($src[0], $out); } catch (Throwable $e) { error_log('JP import: ' . $e->getMessage()); }
      flock($lock, LOCK_UN);
    }
  }
  
  try { $db = is_file($out) ? new PDO('sqlite:' . $out) : (demo() ? sample_db() : null); if (!$db) return null; $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); }
  catch (Throwable $e) { error_log('JP db: ' . $e->getMessage()); $db = null; }
  return $db;
}
function demo() { return (bool) preg_match('/(^|\.)necmardemo\.nl$|^localhost$/', strtok(host(), ':')); }
function sample() { return demo() && !is_file(data_dir() . '/parts.sqlite'); }
function rows($sql, $a = []) { if (!db()) return []; $q = db()->prepare($sql); $q->execute($a); return $q->fetchAll(); }
function cat_counts() { static $c; return $c ??= array_column(rows('SELECT cat, COUNT(*) n FROM parts GROUP BY cat'), 'n', 'cat'); }

/* without the price list the browser asks the public NHTSA service for models */
/* lib/vehicles.json: make > model > [year ranges, engines], engine = [fuel, litres, cylinders, hp, from, to].
   Built from US EPA fuel economy and test car data and the Canadian Vehicle Specifications. */
function vehicles() { static $v; return $v ??= json_decode(file_get_contents(__DIR__ . '/vehicles.json'), true) ?: []; }
function sold($model, $y) { foreach ($model[0] as [$a, $b]) if ($y >= $a && $y <= $b) return true; return false; }
function makes_for($y) { return array_keys(array_filter(vehicles(), fn($m) => (bool) array_filter($m, fn($x) => sold($x, $y)))); }
function models_for($y, $make) { return array_map('strval', array_keys(array_filter(vehicles()[$make] ?? [], fn($x) => sold($x, $y)))); }
/* [fuel => [[value, years]]] */
function engines_for($y, $make, $model) {
  $out = []; $names = ['G' => 'Gasoline', 'H' => 'Hybrid', 'D' => 'Diesel', 'E' => 'Electric'];
  foreach (vehicles()[$make][$model][1] ?? [] as [$f, $l, $c, $hp, $a, $b]) {
    if ($y < $a || $y > $b) continue;
    $t = $f === 'E' ? 'Electric' : number_format($l, 1) . 'L' . ($c ? " $c-cyl" : '') . ['G' => '', 'H' => ' hybrid', 'D' => ' diesel'][$f];
    if ($hp) $t .= ", $hp hp (" . round($hp * 0.7457) . ' kW)';
    $out[$names[$f]][$t] = [$t, $a === $b ? "$a" : "$a to $b"];
  }
  return array_map('array_values', $out);
}

function norm_model($m, $make) {
  $m = preg_replace('/[^A-Z0-9]/', '', strtoupper($m)); $k = preg_replace('/[^A-Z0-9]/', '', strtoupper($make));
  foreach ([$k, 'RAM'] as $p) if ($p !== '' && strlen($m) > strlen($p) && str_starts_with($m, $p)) $m = substr($m, strlen($p));
  return $m;
}
function model_fits($vehicle, $part) {
  if ($part === '' || $vehicle === '') return false;
  if ($vehicle === $part) return true;
  foreach (['COROLLACROSS', 'COROLLAIM', 'ROGUESPORT', 'OUTLANDERSPORT', 'ECLIPSECROSS', 'CIVICDELSOL', 'PRIUSC', 'PRIUSV', 'TRANSITCONNECT', 'BRONCOSPORT', 'BLAZEREV', 'EQUINOXEV', 'SILVERADOEV', 'SIERRAEV', 'MUSTANGMACHE', 'ENCOREGX', 'CAMRYSOLARA', 'RANGEROVERSPORT', 'RANGEROVEREVOQUE', 'RANGEROVERVELAR'] as $x)
    if (str_starts_with($vehicle, $x) !== str_starts_with($part, $x)) return false;
  return strlen($part) >= 3 && str_starts_with($vehicle, $part);
}
/* catalogue names (mk, md) that belong to one vehicle */
function vehicle_models($make, $model) {
  $mk = in_array($make, ['Dodge', 'Ram'], true) ? ['Dodge', 'Ram'] : [$make]; $v = norm_model($model, $make); $out = [];
  $also = ['MX5MIATA' => 'MIATA', 'CK1500' => 'C1500', 'CK2500' => 'C2500', 'CK3500' => 'C3500', 'ROGUESPORT' => 'QASHQAI', 'QASHQAI' => 'ROGUESPORT', 'OPTIMA' => 'MAGENTIS', 'MAGENTIS' => 'OPTIMA', 'ALLURE' => 'LACROSSE', 'TJ' => 'WRANGLER'][$v] ?? '';
  foreach (rows("SELECT DISTINCT mk, md FROM parts WHERE md<>'' AND mk COLLATE NOCASE IN (" . implode(',', array_fill(0, count($mk), '?')) . ')', $mk) as $r)
    if (model_fits($v, $p = norm_model($r['md'], $r['mk'])) || ($also && model_fits($also, $p))) $out[] = $r['md'];
  return array_values(array_unique($out));
}
