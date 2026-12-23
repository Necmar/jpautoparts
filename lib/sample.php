<?php
/*
 * Example products for the demo site only. They disappear by themselves as soon as
 * the real price list is on the server (see README). All numbers and prices are made up.
 */
if (!defined('JP')) exit;

const SAMPLE = [
  'brakes' => ['Front brake pads, ceramic|42.50', 'Rear brake pads, ceramic|38.90', 'Front brake disc, vented|56.75|wheel-bearings', 'Rear brake disc, solid|44.20|wheel-bearings', 'Brake caliper, front left|89.00', 'Brake master cylinder|112.40'],
  'suspension' => ['Complete strut, front left|128.00', 'Complete strut, front right|128.00', 'Shock absorber, rear|54.60', 'Lower control arm with ball joint|76.30', 'Sway bar link kit|18.95', 'Coil spring, front|47.80'],
  'engine-cooling' => ['Timing chain kit|189.00', 'Water pump with gasket|67.40', 'Radiator, aluminium core|154.90', 'Serpentine belt|21.75', 'Thermostat with housing|33.60', 'Engine mount, front|49.25'],
  'alternators-starters' => ['Alternator, 130 A|214.00|alternator', 'Alternator, 150 A|246.50|alternator', 'Starter motor, 1.4 kW|162.75|alternator', 'Starter motor, 2.0 kW|188.00|alternator', 'Battery, 12 V 70 Ah|139.00|battery', 'Voltage regulator|36.20|alternator'],
  'sensors-ignition' => ['Spark plug, iridium|11.80', 'Ignition coil|39.90', 'Oxygen sensor, upstream|58.40', 'ABS wheel speed sensor|27.65', 'Mass air flow sensor|94.00', 'Camshaft position sensor|24.30'],
  'steering' => ['Outer tie rod end|19.40', 'Inner tie rod|22.85', 'Rack and pinion, power|268.00', 'Power steering pump|119.50', 'Steering boot kit|12.60', 'Idler arm|34.75'],
  'ac-heating' => ['AC compressor with clutch|236.00', 'AC condenser|118.90', 'Blower motor|61.30', 'Heater core|72.15', 'Expansion valve|19.85', 'Cabin air filter|13.40|filters'],
  'body-windows' => ['Window regulator with motor|74.60', 'Hood lift support, pair|29.90', 'Outside door handle|24.15', 'Side mirror, power heated|83.00', 'Tailgate lift support|18.45', 'Door lock actuator|37.70'],
  'drivetrain' => ['CV axle, front left|98.00', 'CV axle, front right|98.00', 'Clutch kit|212.50', 'Wheel side CV boot kit|16.90', 'Transmission mount|42.35', 'Drive shaft support bearing|58.20'],
  'fuel-system' => ['Fuel pump module|167.00', 'Fuel injector|52.40', 'Throttle body|134.80', 'Purge valve|28.95', 'Fuel filter|14.70|oil-filter', 'Fuel pressure regulator|46.10'],
  'wheel-bearings' => ['Wheel hub assembly, front|84.50', 'Wheel hub assembly, rear|79.90', 'Wheel bearing kit|36.40', 'Wheel seal|7.25', 'Wheel stud, set of 5|9.80', 'Axle nut|5.60'],
  'filters' => ['Oil filter|8.45|oil-filter', 'Engine air filter|16.20', 'Performance air filter|48.00', 'Transmission filter kit|31.90|oil-filter', 'Oil filter, heavy duty|13.75|oil-filter', 'Air filter, heavy duty|27.60'],
  'exhaust' => ['Catalytic converter, direct fit|318.00', 'Muffler|92.40', 'Exhaust manifold gasket|14.85', 'Flex pipe|26.30', 'Exhaust hanger|6.40', 'Front exhaust pipe|87.10'],
  'lighting' => ['Headlight assembly, left|146.00', 'Headlight assembly, right|146.00', 'Fog light, pair|58.50', 'LED bulb H11, pair|34.90', 'Headlight bulb H7|9.95', 'Turn signal lamp|21.40'],
  'other' => ['Battery terminal set|8.60|battery', 'Fuse assortment, blade type|11.95|battery', 'Hose clamp set|13.20|hero-parts', 'Vacuum hose, 3 m|9.40|hero-parts', 'Gasket maker, 85 g|12.75|engine-cooling', 'Bolt and clip kit|17.30|hero-parts'],
];
/* shown on the homepage */
const POPULAR = ['JP-10103', 'JP-10201', 'JP-10401', 'JP-10501', 'JP-11202', 'JP-11401', 'JP-11201', 'JP-10405'];

function sample_db() {
  $db = new PDO('sqlite::memory:');
  $db->exec('CREATE TABLE parts(id INTEGER PRIMARY KEY, brand TEXT, pn TEXT, descr TEXT, price INT, yf INT, yt INT, cat TEXT, mk TEXT, md TEXT, hay TEXT, img TEXT, title TEXT); CREATE TABLE vehicles(year INT, make TEXT, model TEXT);');
  $q = $db->prepare("INSERT INTO parts(brand,pn,descr,price,cat,mk,md,hay,img,title) VALUES('Sample',?,?,?,?,'','',?,?,?)");
  $c = 0;
  foreach (SAMPLE as $cat => $list) {
    $c++;
    foreach ($list as $i => $x) {
      [$name, $price, $img] = explode('|', $x) + [2 => $cat]; $pn = sprintf('JP-1%02d%02d', $c, $i + 1);
      $q->execute([$pn, $name, (int) round($price * 100), $cat, strtoupper("$pn " . str_replace('-', '', $pn) . " $name " . CATS[$cat][0]), $img, $name]);
    }
  }
  return $db;
}
