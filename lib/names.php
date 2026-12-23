<?php
if (!defined('JP')) exit;
/*
 * Turns price list text such as "HOL BMR/HON CIVIC 12-15" into "Blower motor resistor, Honda Civic 2012-2015".
 * The original text stays in the database (parts.descr) and is shown on the part page.
 * Anything we cannot read for certain, such as the position code FRL, is kept as it is, between brackets.
 */
const BRANDS = ['ACP' => '', 'AGN' => 'Agna', 'AIS' => 'Aisin', 'BDX' => 'Bendix', 'DNM' => 'Dynamo', 'DOR' => 'Dorman', 'INR' => 'Inroble', 'MBL' => 'Mitsuboshi', 'MOR' => 'Motorad', 'REA' => 'Reach', 'VAL' => 'Valeo', 'WAL' => 'Walker'];
function brand_name($b) { return (BRANDS[$b] ?? '') ?: $b; }

/* first match wins, tested on the whole description */
const PART_NAMES = [
  'DISCONTINUED' => 'Discontinued part',
  /* Holstein codes */
  '^HOL BMR' => 'Blower motor resistor', '^(HOL )?BWS|PAD WEAR SENSOR' => 'Brake pad wear sensor', '^(HOL|TAFF) CRK|CRANK(SHAFT)? ?POS|CRANK POSITI' => 'Crankshaft position sensor',
  '^(HOL|TAFF) CAM\b|CAM(SHAFT)? POS' => 'Camshaft position sensor', '^(HOL|TAFF) CTS|COOLANT TEMP(ERATURE)? SENSOR' => 'Coolant temperature sensor', '^HOL IAC' => 'Idle air control valve', '^HOL EGR' => 'EGR valve', '^HOL BLS' => 'Brake light switch',
  'ABS HARN' => 'ABS sensor harness', '^(HOL|TAFF) ABS|ABS (WHEEL )?(SPEED )?SEN' => 'ABS wheel speed sensor',
  /* brakes */
  'COATED ?& ?DRILLED ROTOR' => 'Coated and drilled brake rotor', 'SEMI-COATED ROTOR' => 'Semi-coated brake rotor', 'SEMI-COATED DRUM' => 'Semi-coated brake drum', 'COATED (BRAKE )?(ROTOR|DISC)' => 'Coated brake rotor', 'SEVERE DUTY ROTOR' => 'Severe duty brake rotor',
  '(BRK|BRAKE) DRUM' => 'Brake drum', '(BRK|BRAKE) ROT|^INROBLE ROTOR|\bROTOR$|ROTOR\/\d' => 'Brake rotor', 'CALIPER' => 'Brake caliper', '(BRAKE|BRK|\bBR) SHOE' => 'Brake shoes', 'PARK SHOE' => 'Parking brake shoes', 'PARKING BRAKE KIT' => 'Parking brake kit', 'BRAKE HOSE' => 'Brake hose', 'BRAKE CABLE' => 'Brake cable',
  'METLOK PAD' => 'Metlok brake pads', '(BENDIX|POWER STOP|RIGHT STOP|PSD).*CERA|CERAMIC PAD' => 'Ceramic brake pads', 'POWER STOP SEMI-MET|RIGHT STOP SEMI' => 'Semi-metallic brake pads', 'BENDIX.*MET\b|BENDIX.*METAL' => 'Metallic brake pads',
  '(WHEEL|WHL|WL) CYL' => 'Wheel cylinder', 'CLUTCH MASTER CYL' => 'Clutch master cylinder', 'CLUTCH SLAVE CYL' => 'Clutch slave cylinder', 'CLUTCH RELEASE CYL' => 'Clutch release cylinder', 'CLUTCH RELEASE BEARING AND SLA' => 'Clutch release bearing and slave cylinder', 'FAN CLUTCH KIT' => 'Water pump and fan clutch kit', '^CLUTCH KIT' => 'Clutch kit', 'MAS(TER)? CYL' => 'Master cylinder',
  /* suspension and steering */
  'STRUT[- ]PLUS|COMP(LETE)? STRUT' => 'Complete strut', 'STRUT MOUNT KIT' => 'Strut mount kit', 'STRUT MOUNT' => 'Strut mount', 'STRUT BOOT' => 'Strut boot', 'SHOCK MOUNT' => 'Shock mount', 'GAS STRUT|SUSPENSION STRUT|\bSTRUT\b' => 'Strut', 'SHOCKS WITH COIL' => 'Shock absorbers with coil spring', 'GAS SHOCK' => 'Gas shock absorber', '\bSHOCKS?\b' => 'Shock absorber',
  'POWER LIFT SUP' => 'Power lift support', 'LIFT SUPPORT' => 'Lift support', 'STEERING STABILIZER' => 'Steering stabilizer', 'STEERING DAMPER' => 'Steering damper', 'STEERING SHAFT' => 'Steering shaft',
  '(ARM|CTR) BUSH' => 'Control arm bushing', '^(SK |BAW |SKC |RTS )?(ALUM )?(CTR|CTL|CTN|CTRL|C)[ .]?(ARM)?\b|CONTR[OA]L ARM' => 'Control arm', 'TRAILING ARM' => 'Trailing arm', 'LATERAL ARM' => 'Lateral arm', 'IDLER ARM' => 'Idler arm', 'PITMAN ARM' => 'Pitman arm', 'THRUST LINK' => 'Thrust link', 'CENTER LINK' => 'Center link',
  '(SWAY|SWY) BAR LINK|S\/BAR LINK|^(API )?LINK KIT' => 'Sway bar link', '(SWAY|SWY) BAR' => 'Sway bar', 'BALL JOINT' => 'Ball joint', 'OUTER TIE ROD' => 'Outer tie rod end', 'INNER TIE ROD' => 'Inner tie rod', 'TIE ROD END' => 'Tie rod end', 'TIE ROD|\bT\/ROD' => 'Tie rod', 'KNUCKLE' => 'Steering knuckle',
  '(POWER STEERING|\bPS|POWER STR).*(PRESS)' => 'Power steering pressure hose', '(POWER STEERING|\bPS|POWER STR).*(RET)' => 'Power steering return hose', 'POWER STEERING RESERVOIR HOSE' => 'Power steering reservoir hose', 'POWER STEERING END FIT' => 'Power steering end fitting',
  /* wheels and driveline */
  'HUB REP' => 'Wheel hub repair kit', 'HUB (BR|BEAR)|WHEEL HUB' => 'Wheel hub and bearing', '(WHEEL|WHL) (BRG|BEARING)' => 'Wheel bearing', 'TAPER BEARING' => 'Taper bearing', '^AXLE' => 'CV axle', 'DRIVE SHAFT' => 'Drive shaft', 'TRANSMISSION PAN' => 'Transmission pan', 'FLYWHEEL' => 'Flywheel', 'TRANS OIL COOLER' => 'Transmission oil cooler',
  /* cooling and climate */
  '(RADIATOR|\bRAD) CAP' => 'Radiator cap', 'RADIATOR|\/RADI?\b' => 'Radiator', 'CONDENSER' => 'AC condenser', 'EVAPORATOR' => 'AC evaporator', 'COMPRESSOR' => 'AC compressor', 'HEATER CONTROL VALVE' => 'Heater control valve', 'HEATER HOSE CONN' => 'Heater hose connector', 'HEATER CORE' => 'Heater core', 'BLOWER (ASSY|MOTOR)' => 'Blower motor', 'COOLING FAN (ASSY|MOTOR)' => 'Cooling fan', 'FAN CLUTCH' => 'Fan clutch', 'CHARGED? AIR COOLER' => 'Charge air cooler',
  'WASHER PUMP' => 'Washer pump', '(TIMING|TMG) (BELT )?K.*(WATER|W\/P)' => 'Timing kit with water pump', 'WATER PUMP' => 'Water pump', '(THERMOSTAT|THERMST) HOUS|HOUSING THERMOSTAT|THERMOSTAT HOUS' => 'Thermostat housing', 'THERMOSTA' => 'Thermostat', 'COOLANT (WATER )?OUTLET|WATER OUTLET' => 'Coolant outlet', 'COOLANT RESERVOIR CAP' => 'Coolant reservoir cap', 'COOLANT PIPE' => 'Coolant pipe', 'COOLANT TEMPERATURE SEND' => 'Coolant temperature sender',
  /* electrical */
  'ALT(ERNATOR)?\b' => 'Alternator', 'STARTERS?\b|\bSTR-|\bSTA\b' => 'Starter', 'IGNITION COIL|COIL ON PLUG|IGN C(OIL)?\b' => 'Ignition coil', 'SPARK PLUG' => 'Spark plug', 'COP BOOT' => 'Coil on plug boots', 'WIRE SET' => 'Spark plug wire set', 'EXHAUST GAS TEMP' => 'Exhaust gas temperature sensor',
  'AIR FUEL R' => 'Air fuel ratio sensor', '\b[O0]2 SENSOR|\d-W .*SENSOR|TITANIA SENSOR' => 'Oxygen sensor', 'MASS AIR FLOW|\bMAF\b' => 'Mass air flow sensor', 'MAP SENSOR|MANIFOLD ABSOLUTE' => 'MAP sensor', 'KNOCK' => 'Knock sensor', 'THROTTLE (POSITION )?SENSOR' => 'Throttle position sensor', 'THROTTLE BODY' => 'Throttle body', 'VEHICLE SPEED SENSOR' => 'Vehicle speed sensor', 'VARIABLE VALVE T|VVT SOL' => 'Variable valve timing solenoid', 'OIL CONTROL VALVE' => 'Oil control valve',
  /* engine and fuel */
  'DIRECT INJECTION PUMP' => 'Direct injection fuel pump', 'MECH FUEL PUMP' => 'Mechanical fuel pump', 'FUEL PUMP MODU' => 'Fuel pump module', 'FUEL PUMP SENDER' => 'Fuel pump and sender assembly', 'FUEL PUMP HANGER|^HANGER ASSY' => 'Fuel pump hanger assembly', 'FUEL PUMP KIT' => 'Fuel pump kit', 'FUEL PUMP' => 'Fuel pump', 'FUEL (TANK|LEVEL) SENDING' => 'Fuel level sending unit', 'LOCKING FUEL CAP' => 'Locking fuel cap', 'TETHERED FUEL CAP' => 'Tethered fuel cap', 'FUEL CAP$' => 'Fuel cap',
  'TIMING CHAIN KIT' => 'Timing chain kit', 'CHAIN TENSIONER|TIMING CHAIN GUIDE.*TENS' => 'Timing chain tensioner', 'CHAIN GUIDE' => 'Timing chain guide', 'TIMING CAMSHAFT SPR' => 'Camshaft timing sprocket', 'TIMING CRANKSHAFT SPR' => 'Crankshaft timing sprocket', 'OIL PUMP CHAIN' => 'Oil pump chain', 'OIL PUMP SPR' => 'Oil pump sprocket', 'OIL PUMP' => 'Oil pump', 'TIMING CHAIN' => 'Timing chain', 'TIMING BELT (COMPONENT )?KIT' => 'Timing belt kit', 'TIMING BELT TENS' => 'Timing belt tensioner', 'TIMING BELT IDL' => 'Timing belt idler', 'TIMING BELT' => 'Timing belt', 'TIMING SET' => 'Timing set', 'TIMING DAMPER' => 'Timing damper',
  'BELT IDLER|IDLER PUL' => 'Belt idler pulley', 'BELT TENS|TENSIONER ASS|^TENSIONER|HYDRAULIC TENSIONER' => 'Belt tensioner', 'STRETCH BELT KIT' => 'Stretch belt kit', 'STRETCH BELT' => 'Stretch belt', 'V-?BELT' => 'V-belt', '(SERP\.?|SERPENTINE) BELT' => 'Serpentine belt',
  'OIL PAN GASKET' => 'Oil pan gasket set', 'VALVE (CVR|COVER) (GASKET )?SET' => 'Valve cover gasket set', 'HEAD GASKET SET' => 'Head gasket set', 'HEAD GASKET' => 'Head gasket', 'HEAD BOLT' => 'Head bolt set', 'INT MANIFOLD GASKET' => 'Intake manifold gasket', 'EXH MANIFOLD GASKET' => 'Exhaust manifold gasket', 'PLENUM GASKET' => 'Plenum gasket', 'OIL FIL(TER|LER) CAP|^(MOTORAD )?(HD )?OIL CAP' => 'Engine oil cap', 'TURBOCHARGER' => 'Turbocharger', 'FLEX PIPE' => 'Exhaust flex pipe',
  /* filters, body */
  'CAB(IN)? (AIR )?FILTER.*CARBON' => 'Cabin air filter, carbon', 'CAB(IN)? (AIR )?FILTER' => 'Cabin air filter', 'OIL FILTER' => 'Oil filter', 'CARTRIDGE FILTER' => 'Cartridge oil filter', 'AIR FILTER' => 'Air filter', 'DOOR LOCK ACT' => 'Door lock actuator',
  'WIND(OW)? +MOTOR ?& ?REG|WINDOW REG ASS' => 'Window regulator with motor', '(PWR|POWER) WINDOW MOTOR' => 'Window motor', '(WINDOW|WDW) REG' => 'Window regulator', 'WIPER (MOTOR )?LINK' => 'Wiper linkage', 'WIPER MOTOR' => 'Wiper motor', 'WIPER ARM' => 'Wiper arm', 'WIPER' => 'Wiper blade', 'DOOR HINGE' => 'Door hinge pin kit', 'DOOR CHECK' => 'Door check', 'AUTO TRANS FLUID' => 'Automatic transmission fluid',
];
const WORDS = ['ASSY' => 'assembly', 'ASS' => 'assembly', 'ASSEM' => 'assembly', 'BRG' => 'bearing', 'BRK' => 'brake', 'BUSH' => 'bushing', 'CVR' => 'cover', 'CYL' => 'cylinder', 'EXH' => 'exhaust', 'EXT' => 'external', 'HD' => 'heavy duty', 'INT' => 'intake', 'MAS' => 'master', 'POS' => 'position', 'REG' => 'regulator', 'SERP' => 'serpentine', 'TMG' => 'timing', 'WHL' => 'wheel', 'W' => 'with', 'KIT' => 'kit', 'PAN' => 'pan', 'AIR' => 'air', 'OIL' => 'oil', 'CAP' => 'cap', 'SET' => 'set', 'PIN' => 'pin', 'AND' => 'and', 'FOR' => 'for', 'ARM' => 'arm', 'FAN' => 'fan', 'ROD' => 'rod', 'END' => 'end', 'HUB' => 'hub', 'BAR' => 'bar', 'IN' => 'in', 'OF' => 'of', 'ON' => 'on', 'TO' => 'to', 'GAS' => 'gas', 'PAD' => 'pad', 'NEW' => 'new', 'ONE' => 'one', 'ALL' => 'all'];

/* a description with one of these words is about an accessory: only accept a name that says so */
const ACCESSORY = ['PAINT' => 'paint', 'HARNESS' => 'harness', 'BUSH' => 'bush', 'PIVOT' => 'pivot', 'CONNECT' => 'connect', 'CONN\.' => 'connect', 'TUBE' => 'tube', 'COOLANT (RETURN )?LI' => 'line', 'SPRING' => 'spring', 'ACCESSORY$' => 'accessory', 'REPAIR$' => 'repair', 'BRACKET' => 'bracket', 'GEAR' => 'gear', 'PULL' => 'pulley', 'OIL FILTER HOUS' => 'housing', 'BOOST' => 'boost', 'ADAPT' => 'adapter', 'CALIPER KIT' => 'kit', 'PUMP VALVE' => 'valve', 'GASKET' => 'gasket', 'TESTER' => 'tester', 'BOLT' => 'bolt', 'PIN\b' => 'pin'];
const MAKE_CODES = ['AC' => 'Acura', 'ACU' => 'Acura', 'AU' => 'Audi', 'BCK' => 'Buick', 'BUI' => 'Buick', 'BW' => 'BMW', 'CAD' => 'Cadillac', 'CHE' => 'Chevrolet', 'CHEV' => 'Chevrolet', 'CHEVY' => 'Chevrolet', 'CHEVRLT' => 'Chevrolet', 'CV' => 'Chevrolet', 'CHV' => 'Chevrolet', 'CHR' => 'Chrysler', 'CHRY' => 'Chrysler', 'CHRYS' => 'Chrysler', 'DG' => 'Dodge', 'DOD' => 'Dodge', 'FD' => 'Ford', 'FOR' => 'Ford', 'HD' => 'Honda', 'HON' => 'Honda', 'HY' => 'Hyundai', 'HYD' => 'Hyundai', 'HYN' => 'Hyundai', 'HYU' => 'Hyundai', 'HYUN' => 'Hyundai', 'HM' => 'Hummer', 'INF' => 'Infiniti', 'INFI' => 'Infiniti', 'ISU' => 'Isuzu', 'JP' => 'Jeep', 'LEX' => 'Lexus', 'LX' => 'Lexus', 'MAZ' => 'Mazda', 'MB' => 'Mercedes-Benz', 'MER' => 'Mercury', 'MIT' => 'Mitsubishi', 'MITS' => 'Mitsubishi', 'NIS' => 'Nissan', 'NS' => 'Nissan', 'OLD' => 'Oldsmobile', 'PON' => 'Pontiac', 'SAT' => 'Saturn', 'SUB' => 'Subaru', 'SUBA' => 'Subaru', 'TOY' => 'Toyota', 'TY' => 'Toyota', 'VW' => 'Volkswagen'];
const PLACES = ['TRUNK', 'HOOD', 'HATCH', 'LIFTGATE', 'TAILGATE', 'BACK GLASS', 'UNIVERSAL'];

function model_case($m) {
  return preg_replace_callback('/[A-Z0-9]+/', fn($x) => preg_match('/\d/', $x[0]) || (strlen($x[0]) <= 3 && !in_array($x[0], ['FIT', 'RIO', 'KIA', 'FOX', 'RAM', 'VAN', 'SKY', 'ION', 'KEY', 'ALL', 'AND', 'FE', 'CAR'], true)) ? $x[0] : ucfirst(strtolower($x[0])), $m);
}
function full_years($s) {
  $y = fn($n) => ($n > 40 ? 1900 : 2000) + $n;
  return preg_replace_callback('/(?<!\d)(\d\d) ?- ?(\d\d)(?!\d)/', fn($m) => ($a = $y((int) $m[1])) <= ($b = $y((int) $m[2])) ? "$a-$b" : $m[0], $s);
}
/* vehicle text we could not match to one model: keep all of it, only spell out makes and years */
function vehicle_text($s) {
  $s = trim(preg_replace(['/([A-Z&])(\d\d-\d\d)/', '/[*!+]+/', '/\s*;\s*/', '/\s*&(?=\s|$)/', '/\s+/'], ['$1 $2', '', ', ', ' and others', ' '], $s), " ,-(");
  $s = strtr($s, ['L.R.' => 'Land Rover', 'M-B ' => 'Mercedes-Benz ']);
  $s = preg_replace_callback('/\b[A-Z]{2,7}\b/', fn($m) => MAKE_CODES[$m[0]] ?? $m[0], $s);
  $s = preg_replace_callback('/\b[A-Z][A-Z0-9]*\b/', fn($m) => model_case($m[0]), $s);
  return full_years($s);
}
function part_noun($s, &$known = null) {
  $known = true; $head = explode('/', $s)[0];
  foreach (PART_NAMES as $re => $n) if (preg_match('~' . $re . '~', $s)) {
    foreach (ACCESSORY as $a => $w) if (preg_match("~$a~", $head) && stripos($n, $w) === false) continue 2;
    return $n;
  }
  $known = false;
  $t = trim(preg_replace('/\s+/', ' ', preg_replace('/[*"]+/', ' ', $head)));
  if (strlen($t) < 5) $t = trim(str_replace(['*', '/'], ['', ' / '], $s));
  return ucfirst(preg_replace_callback("/[A-Z]+/", fn($x) => WORDS[$x[0]] ?? (strlen($x[0]) > 3 ? strtolower($x[0]) : $x[0]), $t));
}
function readable($s, $cat = '', $mk = '', $md = '', $yf = null, $yt = null) {
  $s = trim($s); $t = part_noun($s); $p = explode('/', $s); $seg = trim($p[1] ?? '');
  if (str_contains($t, 'brake pads')) $t .= preg_match('/\bWO\/KIT/', $s) ? ', no hardware' : (preg_match('/\bW\/KIT|PAD\/KIT/', $s) ? ' with hardware' : '');
  if ($t === 'Control arm' && preg_match('/W[ \/]?\s*BJ/', $s)) $t .= ' with ball joint';
  if (preg_match('/\/ ?PAIR\b/', $s)) $t .= ', pair';
  if ($md && !$yf && preg_match('/[A-Z0-9] (\d\d)$/', $seg, $m) && !str_ends_with($seg, $md) && ((int) $m[1] >= 84 || (int) $m[1] <= 27)) $yf = ((int) $m[1] > 40 ? 1900 : 2000) + (int) $m[1];
  $dated = preg_match('/\d\d ?- ?\d\d/', $seg);
  if ($md && ($yf || !preg_match('/\d/', str_replace($md, '', $seg)))) {
    $v = str_starts_with(strtoupper($md), strtoupper($mk)) ? model_case($md) : "$mk " . model_case($md);
    if (preg_match('/&|[;,]/', $seg)) $v .= ' and others';
    if ($yf) $v .= ' ' . ($yt && $yt != $yf ? "$yf-$yt" : $yf);
    $t .= ", $v";
    if (preg_match('/\((FRONT|FRT|REAR)\s*([LRB])?/', $s, $m) || preg_match('/[\dA-Z] ?(FRONT|FRT|REAR)\s*(L|R|B|LEFT|RIGHT|BOTH)?$/', $seg, $m)) {
      $t .= ', ' . ($m[1] === 'REAR' ? 'rear' : 'front') . (['L' => ' left', 'R' => ' right', 'B' => ' left or right'][($m[2] ?? '')[0] ?? ''] ?? '');
    } elseif (preg_match('/^\d\d.* (FL|FR|RL|RR|FRL|FLR|LH|RH)$/', $seg, $m)) {
      $t .= ['LH' => ', left', 'RH' => ', right'][$m[1]] ?? " ($m[1])";
    } elseif (preg_match('/\d\d ?-? ?\d\d\s*([A-Z][A-Z0-9. ]*)\)?\**$/', $seg, $m) && !str_contains($m[1], trim($md))) {
      $c = trim($m[1]); $sure = ['LH' => 'left', 'RH' => 'right', 'FR LH' => 'front left', 'FR RH' => 'front right'] + (in_array($cat, ['brakes', 'wheel-bearings'], true) ? ['F' => 'front', 'R' => 'rear'] : []);
      if (!preg_match('/^\d\d/', $seg)) $t .= isset($sure[$c]) ? ", $sure[$c]" : " ($c)";
    }
  } elseif ($mk && $seg !== '' && ($dated || preg_match('/[A-Z]{3}/', $seg))) $t .= ', ' . (in_array($cat, ['brakes', 'wheel-bearings'], true) ? preg_replace(['/(\d\d) ?F$/', '/(\d\d) ?R$/'], ['$1, front', '$1, rear'], vehicle_text($seg)) : vehicle_text($seg));
  elseif ($dated && preg_match('/[A-Z]{2}/', $seg)) $t .= ', ' . vehicle_text($seg);
  elseif (in_array($seg, PLACES, true)) $t .= ', ' . strtolower($seg);
  elseif (preg_match('/^(F|R|FR|RR|FL|RL|L)$/', $seg)) $t .= " ($seg)";
  if (preg_match('/DISCONT|DISCTN|DISCON\b/', $s) && $t !== 'Discontinued part') $t .= ', discontinued';
  return $t;
}
