<?php


include 'dbconfig.php';


$name = (isset($_POST['name']) && $_POST['name'] !='') ? $_POST['name']: '';
$password = (isset($_POST['password']) && $_POST['password'] !='') ? $_POST['password']: '';
$subject = (isset($_POST['subject']) && $_POST['subject'] !='') ? $_POST['subject']: '';
$content = (isset($_POST['content']) && $_POST['content'] !='') ? $_POST['content']: '';
$code = (isset($_POST['code']) && $_POST['code'] !='') ? $_POST['code']: '';

if($code == 'undefined'){
    $code = 'freeboard';
}


//비밀번호 단방향 암호화 
$pwd_hash = password_hash($password,PASSWORD_BCRYPT);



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
 //DB 에 insert 

$sql = "INSERT INTO mboard (code,name,subject,password,content,imglist,ip,rdate) 
VALUES(:code,:name,:subject,:password,:content,:imglist,:ip ,NOW())";

$ip = $_SERVER['REMOTE_ADDR'];

$stmt = $conn->prepare($sql);
$stmt->bindParam(':code',$code);
$stmt->bindParam(':name',$name);
$stmt->bindParam(':subject',$subject);
$stmt->bindParam(':password',$pwd_hash);
$stmt->bindParam(':content',$content);
$stmt->bindParam(':imglist',$imglist);
$stmt->bindParam(':ip',$ip);
$stmt->execute();

$arr = ['result' => 'success'];
$j = json_encode($arr);
die($j);




























?>