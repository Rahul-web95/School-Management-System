<?php
require('fpdf/fpdf.php');

// Create PDF object
$pdf = new FPDF();

// Add a page
$pdf->AddPage();

// Set font (Arial, Bold, Size 16)
$pdf->SetFont('Arial', 'B', 16);

// Add a cell (width, height, text)
$pdf->Cell(40, 10, 'Hello Rahul!');

// Output PDF
$pdf->Output();
?>