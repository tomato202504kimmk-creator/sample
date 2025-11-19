<?php
session_start();
$edit_idx = (isset($_SESSION['edit_idx']) && $_SESSION['edit_idx'] != '' && is_numeric($_SESSION['edit_idx'])) ? $_SESSION['edit_idx'] : '';

include 'dbconfig.php';

$name = (isset($_POST['name']) && $_POST['name'] != '') ? $_POST['name'] : '';
$password = (isset($_POST['password']) && $_POST['password'] != '') ? $_POST['password'] : '';
$subject = (isset($_POST['subject']) && $_POST['subject'] != '') ? $_POST['subject'] : '';
$content = (isset($_POST['content']) && $_POST['content'] != '') ? $_POST['content'] : '';
$idx = (isset($_POST['idx']) && $_POST['idx'] != '' && is_numeric($_POST['idx'])) ? $_POST['idx'] : '';

if($idx == ''){
    $arr = ['result' => 'empty_idx'];
    die(json_encode($arr));
}

if ($edit_idx != $idx){
    $arr = ['result' => 'denied'];
    die(json_encode($arr));
}

$pwd_hash = '';
if($password != ''){
    $pwd_hash = password_hash($password,PASSWORD_BCRYPT);
}

preg_match_all("/<img[^>]+src=[\"']?([^\"'>]+)[\"']?/i", $content, $matches);

$img_array = [];

foreach ($matches[1] as $key => $val) {

    // base64 형식인지 확인
    if (preg_match('/^data:image\/(\w+);base64,/', $val, $type_match)) {
        $ext = strtolower($type_match[1]);
        $ext = ($ext === 'jpeg') ? 'jpg' : $ext;

        $base64_data = substr($val, strpos($val, ',') + 1);
        $base64_data = str_replace(' ', '+', $base64_data); // 공백 보정

        $decoded_data = base64_decode($base64_data);

        if ($decoded_data === false) {
            // 디코딩 실패 → 다음 이미지로
            continue;
        }

        $filename = date('YmdHis') . "_$key.$ext";
        $filepath = __DIR__ . "/upload/$filename";

        file_put_contents($filepath, $decoded_data);
        $img_array[] = "upload/$filename";

        // content 안에 base64 src → 파일 경로로 치환
        $content = str_replace($val, "upload/$filename", $content);
    } else {
        // 외부 이미지 URL 또는 잘못된 형식은 무시
        continue;
    }
}

 $imglist = implode('upload/',$img_array);

if($pwd_hash != ''){
  $sql = "UPDATE mboard SET name=:name, subject=:subject, content=:content, imglist=:imglist, password=:password
  WHERE idx=:idx";
}else{
  $sql = "UPDATE mboard SET name=:name, subject=:subject, content=:content, imglist=:imglist
  WHERE idx=:idx";
}


$stmt = $conn->prepare($sql);
$stmt->bindParam(':name',$name);

if($pwd_hash != ''){
    $stmt->bindParam(':password',$pwd_hash);
}
$stmt->bindParam(':subject',$subject);
$stmt->bindParam(':content', $content); 
$stmt->bindParam(':imglist', $imglist); 
$stmt->bindParam(':idx',$idx); 
$stmt->execute();

$arr = ['result' => 'success'];
die(json_encode($arr));


?>