<?php
require_once("../../auto_load.php");
if (!Security::isAdmin()) { http_response_code(403); exit("ไม่มีสิทธิ์"); }

// Config Margin and Row height
$left = 20;
$top = 10;
$right = 10;
$height = 6;

function ConvertText($text) {
  return iconv("UTF-8", "cp874", $text);
}

function printHeader($pdf, $height, $page_width, $right, $subject, $subject_id, $d, $t, $grp, $teacher, $pwd) {
  $pdf->AddPage();
  $pdf->SetFont("sarabun", 'B', 18);
  $pdf->Cell(0, $height, ConvertText("วิทยาลัยอาชีวศึกษาร้อยเอ็ด"), 0, true, 'C');
  $pdf->Cell(0, $height, ConvertText("รายชื่อผู้เข้าสอบ"), 0, true, 'C');
  $pdf->SetFont("sarabun", '', 16);
  
  $str_subject = ConvertText("วิชา $subject ($subject_id)");
  $w_str_subject = $pdf->GetStringWidth($str_subject);
  $pdf->Cell($w_str_subject, $height, $str_subject, 0, 0, 'L');
  $str_dt = ConvertText("$d ($t)");
  $w_str_dt = $pdf->GetStringWidth($str_dt);
  $pdf->SetX($page_width - $w_str_dt - $right);
  $pdf->SetFont("sarabun", 'B', 16);
  $pdf->Cell($w_str_dt, $height, $str_dt, 0, 0, 'R');
  $pdf->SetFont("sarabun", '', 16);
  $pdf->Ln();

  $str_group = ConvertText("กลุ่มเรียน $grp");
  $w_str_group = $pdf->GetStringWidth($str_group);
  $pdf->Cell($w_str_group, $height, $str_group, 0, 0, 'L');

  $str_teacher = ConvertText("ครูผู้สอน $teacher / $pwd");
  $w_str_teacher = $pdf->GetStringWidth($str_teacher);
  $pdf->SetX($page_width - $w_str_teacher - $right);
  $pdf->Cell($w_str_teacher, $height, $str_teacher, 0, 0, 'R');
  $pdf->Ln();
  $pdf->Ln();
}

function printHeaderTable($pdf, $height) {
  $pdf->SetFont("sarabun", 'B', 16);
  $pdf->Cell(20, $height+2, ConvertText("เลขที่"), 1, 0, 'C');
  $pdf->Cell(40, $height+2, ConvertText("รหัสประจำตัว"), 1, 0, 'C');
  $pdf->Cell(60, $height+2, ConvertText("ชื่อ-สกุล"), 1, 0, 'C');
  $pdf->Cell(60, $height+2, ConvertText("ลงลายมือชื่อ"), 1, 0, 'C');
  $pdf->SetFont("sarabun", '', 16);
  $pdf->Ln();
}

function printFooter($pdf, $height) {
  $pdf->SetY(-36);
  $pdf->Cell(80, $height, ConvertText("  .....................................................  "), 0, true, 'R');
  $pdf->Cell(80, $height, ConvertText("(.......................................................)"), 0, true, 'R');
  $pdf->SetY(-36);
  $pdf->Cell(140, $height, ConvertText("  .....................................................  "), 0, true, 'R');
  $pdf->Cell(140, $height, ConvertText("(.......................................................)"), 0, true, 'R');
}

$id = $_GET["id"];
$item = new Item();
$result = $item->retrievePrint($id);
$row = $result->fetch_object();

$subject = $row->subject;
$subject_id = $row->subject_id;
$grp_id = $row->grp_id;
$pwd = $row->pwd;
$pieces = explode(" ", $row->d_begin);
$d = ThaiDate::getDate($pieces[0], 3);
$t = $pieces[1];
$grp = $row->grp;
$teacher = $row->name;

$student = new Student();
$res_student = $student->retrieveGroup($grp_id);
// print_r($res_student);
// return;



define('FPDF_FONTPATH','../../fpdf/font/');
require("../../fpdf/fpdf.php");

$pdf = new FPDF();
$pdf->SetMargins($left, $top, $right); // left, top, right
$page_width = $pdf->GetPageWidth();

// '' => Normal, 'B' => Bold, 'I' => Italic, 'BI' => Bold Italic
// $pdf->AddFont('angsana', '', 'angsa.php');
// $pdf->AddFont('angsana', 'B', 'angsab.php');

$pdf->AddFont('sarabun', '', 'THSarabunNew.php');
$pdf->AddFont('sarabun', 'B', 'THSarabunNew_b.php');

// Header
printHeader($pdf, $height, $page_width, $right, $subject, $subject_id, $d, $t, $grp, $teacher, $pwd);
// Header Table
printHeaderTable($pdf, $height);

$i = 1;
$num_row = $i;
while ($data = $res_student->fetch_object()):
  if ($num_row > 32) {
    printFooter($pdf, $height);
    $num_row = 0;
    printHeader($pdf, $height, $page_width, $right, $subject, $subject_id, $d, $t, $grp, $teacher, $pwd);
    printHeaderTable($pdf, $height);
  }
  $pdf->Cell(20, $height, $i, 1, 0, 'C');
  $pdf->Cell(40, $height, ConvertText($data->student_id), 1, 0, 'C');
  $pdf->Cell(60, $height, ConvertText($data->name), 1, 0, 'L');
  $pdf->Cell(60, $height, "", 1, 0, 'C');
  $pdf->Ln();
  $i++;
  $num_row++;
endwhile;

$pdf->Ln();
$i--;
$pdf->Cell(0, $height, ConvertText("จำนวนทั้งหมด  $i  คน  เข้าสอบ ........... คน   ขาดสอบ ........... คน"), 0, 0, 'L');



printFooter($pdf, $height);

$pdf->Output();
?>