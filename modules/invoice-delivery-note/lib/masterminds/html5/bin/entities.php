<?php
if ( ! defined( 'ABSPATH' ) ) {
  return;
}
/**
 * Fetch the entities.json file and convert to PHP datastructure.
 */

// The URL to the official entities JSON file.
$esfw_ENTITIES_URL = 'http://www.w3.org/TR/2012/CR-html5-20121217/entities.json';

$esfw_payload = file_get_contents($esfw_ENTITIES_URL);
$esfw_json = json_decode($esfw_payload);

$esfw_table = array();
foreach ($esfw_json as $esfw_name => $esfw_obj) {
    $esfw_sname = substr($esfw_name, 1, -1);
    $esfw_table[$esfw_sname] = $esfw_obj->characters;
}

echo '<?php
namespace Masterminds\\HTML5;
/** Entity lookup tables. This class is automatically generated. */
class Entities {
  public static $byName = ';
echo wp_json_encode( $esfw_table, JSON_PRETTY_PRINT );
echo ';
}' . PHP_EOL;
//print serialize($esfw_table);
