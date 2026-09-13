<style>
    body {
      color: white;
      background-color: black;
    }
</style>
<?php
// converts PicoScope csv export to local format
// start number in the resulting filename can be specified like:
// http://localhost/ChartConvert.php?s=574

$dir = "new logs/";
$handler = opendir($dir);
$results = array();
$highest_num = 0;
while ($file = readdir($handler)) {
    if ($file != "." && $file != "..") {
        if(preg_match('/\d{8}-\d{4}.csv/', $file)) {
            $results[] = $file;
            continue;
        }
        if (preg_match('/voltage4_log_(\d+).txt/', $file, $match)) {
            if ($match[1] > $highest_num) {
                $highest_num = $match[1];
            }
        }
    }
}

if (isset($_GET["s"])) {
    $highest_num = intval($_GET["s"]) - 1;
}

sort($results);

foreach ($results as $file) {
    $lines = file($dir.$file);
    print $file;
    $is_data = false;
    $min_zeros1 = null;
    $min_zeros2 = null;
    foreach ($lines as $line) {
        if ($is_data) {
            $arr = explode(",", trim($line));
            $num_zeros = strlen($arr[1]) - strlen(rtrim($arr[1], "0"));
            if ($min_zeros1 === null || $num_zeros < $min_zeros1) {
                $min_zeros1 = $num_zeros;
            }
            $num_zeros = strlen($arr[2]) - strlen(rtrim($arr[2], "0"));
            if ($min_zeros2 === null || $num_zeros < $min_zeros2) {
                $min_zeros2 = $num_zeros;
            }
            
        }
        if (trim($line) == "") {
            $is_data = true;
        }
    }
    // print $min_zeros1." ".$min_zeros2."<br />";

    $is_data = false;
    $is_first = true;
    $offset_ts = 0;
    $new_lines = array();
    foreach ($lines as $line) {
        if ($is_data) {
            $arr = explode(",", trim($line));
            if ($min_zeros1 > 0) {
                $arr[1] = substr($arr[1], 0, -$min_zeros1);
            }
            if ($min_zeros2 > 0) {
                $arr[2] = substr($arr[2], 0, -$min_zeros2);
            }
            if ($is_first) {
                $is_first = false;
                $offset_ts = floatval($arr[0]);
            }
            $ts = round(floatval($arr[0]) - $offset_ts, 3);
            $new_lines[] = $ts." ".$arr[1]." ".$arr[2]." 0 0";
        }
        if (trim($line) == "") {
            $is_data = true;
        }
    }
    file_put_contents($dir."voltage4_log_".++$highest_num.".txt", implode(PHP_EOL, $new_lines));
    print " => voltage4_log_".$highest_num.".txt (".(count($new_lines))." lines)<br />";
}

?>