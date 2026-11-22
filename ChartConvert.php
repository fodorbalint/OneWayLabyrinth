<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($_GET["a"] == 1) {
    $dir = "new logs/";
    $newDir = "new logs/orig/";
    $handler = opendir($dir);
    $results = array();
    $highest_num = 0;
    while ($file = readdir($handler)) {
        if ($file != "." && $file != "..") {
            /*if (preg_match('/\d{8}-\d{4}.csv/', $file)) {
                $results[] = $file;
                continue;
            }*/
            if (preg_match('/voltage4_log_(\d+).txt/', $file, $match)) {
                if ($match[1] > $highest_num) {
                    $highest_num = $match[1];
                }
            }
        }
    }

    $files = $_FILES['files'];
    $str = "";
    foreach ($files['name'] as $position => $fileName) {
        $fileTmpName = $files['tmp_name'][$position];
        $fileSize = $files['size'][$position];
        $fileError = $files['error'][$position];

        // Perform basic validations
        if ($fileError === UPLOAD_ERR_OK) {
            $lines = file($fileTmpName);

            $time_us = false; // units can be ms or us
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
                    if (count($arr) > 2) {
                        $num_zeros = strlen($arr[2]) - strlen(rtrim($arr[2], "0"));
                        if ($min_zeros2 === null || $num_zeros < $min_zeros2) {
                            $min_zeros2 = $num_zeros;
                        }
                    }
                }
                if ($line[0] == "(") {
                    if (substr($line, 1, 2) == "us") {
                        $time_us = true;
                    }
                }
                else if (trim($line) == "") {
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
                    if (count($arr) > 2) {
                        if ($min_zeros2 > 0) {
                            $arr[2] = substr($arr[2], 0, -$min_zeros2);
                        }
                    }
                    else {
                        $arr[2] = 0;
                    }
                    if ($is_first) {
                        $is_first = false;
                        $offset_ts = floatval($arr[0]);
                    }
                    if ($time_us) {
                        $ts = round(floatval($arr[0]) - $offset_ts, 3);    
                    }
                    else { // ms
                        $ts = round(floatval($arr[0]) * 1000 - $offset_ts * 1000, 3);
                    }
                    $new_lines[] = $ts." ".$arr[1]." ".$arr[2]." 0 0";
                }
                if (trim($line) == "") {
                    $is_data = true;
                }
            }

            $cleanName = basename($fileName);
            $targetFilePath = $newDir.$cleanName;
            if (move_uploaded_file($fileTmpName, $targetFilePath)) {
                $str .= $cleanName." => voltage4_log_".++$highest_num.".txt (".(count($new_lines))." lines)<br />";
            }
            file_put_contents($dir."voltage4_log_".$highest_num.".txt", implode(PHP_EOL, $new_lines));
        }
        else die("File upload error: ".$fileError);
    }
    $str = substr($str, 0, strlen($str) - 1);

    die($str);
  }
}
?>
<style>
    body {
      color: white;
      background-color: black;
      font-size: 20px;
    }
    #drop-zone {
        display: flex;
        align-items: center;
        justify-content: center;
        width: calc(100% - 24px);
        height: 400px;
        border: 1px solid gray;
        border-radius: 10px;
        padding: 10px;
        color: white;
        background-color: #303030;
        cursor: pointer;
    }
    #file-input {
        display: none;
    }
    #result {
        padding: 20px;
    }
</style>
<body>
    <label id="drop-zone">
        Drop files here or click to upload
        <input type="file" id="file-input" multiple />
    </label>
    <div id="result"></div>
</body>
<script>
    const dropZone = document.getElementById("drop-zone");
    const fileInput = document.getElementById("file-input");
    const result = document.getElementById("result");

    dropZone.addEventListener("drop", dropHandler);
    fileInput.addEventListener("change", (e) => {
        uploadFiles(e.target.files);
    });

    window.addEventListener("drop", (e) => {
        if ([...e.dataTransfer.items].some((item) => item.kind === "file")) {
            e.preventDefault();
        }
    });

    function dropHandler(event) {
        event.preventDefault();
        const files = [...event.dataTransfer.items]
            .map((item) => item.getAsFile())
            .filter((file) => file);

        uploadFiles(files);
    }

    function uploadFiles(files) {
        const formData = new FormData();
        for (let i = 0; i < files.length; i++) {
            formData.append('files[]', files[i]);
        }

        fetch("ChartConvert.php?a=1", {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(data => {
            result.innerHTML = data;
        })
        .catch(error => {
            console.error('Upload failed: ', error);
            alert('Upload failed: ' + error);
        });
    }

    // implementing dragover is needed for the drop event to fire
    dropZone.addEventListener("dragover", (e) => {
        const fileItems = [...e.dataTransfer.items].filter(
            (item) => item.kind === "file",
        );
        if (fileItems.length > 0) {
            e.preventDefault();
            e.dataTransfer.dropEffect = "copy";
            /*if (fileItems.some((item) => item.type.startsWith("image/"))) {
            e.dataTransfer.dropEffect = "copy";
            } else {
            e.dataTransfer.dropEffect = "none";
            }*/
        }
    });

    window.addEventListener("dragover", (e) => {
        const fileItems = [...e.dataTransfer.items].filter(
            (item) => item.kind === "file",
        );
        if (fileItems.length > 0) {
            e.preventDefault();
            if (!dropZone.contains(e.target)) {
                // cursor changes to a block sign when we are not over the drop zone
                e.dataTransfer.dropEffect = "none";
            }
        }
    });

</script>
<?php
die();
// converts PicoScope csv export to local format
// start number in the resulting filename can be specified like:
// http://localhost/ChartConvert.php?s=574

$dir = "new logs/";
$newDir = "new logs/orig/";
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
    $time_us = false; // units can be ms or us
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
            if (count($arr) > 2) {
                $num_zeros = strlen($arr[2]) - strlen(rtrim($arr[2], "0"));
                if ($min_zeros2 === null || $num_zeros < $min_zeros2) {
                    $min_zeros2 = $num_zeros;
                }
            }
        }
        if ($line[0] == "(") {
            if (substr($line, 1, 2) == "us") {
                $time_us = true;
            }
        }
        else if (trim($line) == "") {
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
            if (count($arr) > 2) {
                if ($min_zeros2 > 0) {
                    $arr[2] = substr($arr[2], 0, -$min_zeros2);
                }
            }
            else {
                $arr[2] = 0;
            }
            if ($is_first) {
                $is_first = false;
                $offset_ts = floatval($arr[0]);
            }
            if ($time_us) {
                $ts = round(floatval($arr[0]) - $offset_ts, 3);    
            }
            else { // ms
                $ts = round(floatval($arr[0]) * 1000 - $offset_ts * 1000, 3);
            }
            $new_lines[] = $ts." ".$arr[1]." ".$arr[2]." 0 0";
        }
        if (trim($line) == "") {
            $is_data = true;
        }
    }
    file_put_contents($dir."voltage4_log_".++$highest_num.".txt", implode(PHP_EOL, $new_lines));
    rename($dir.$file, $newDir.$file);
    print " => voltage4_log_".$highest_num.".txt (".(count($new_lines))." lines)<br />";
}
?>