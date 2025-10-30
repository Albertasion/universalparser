<?php

namespace UniversalParser\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use UniversalParser\Database\ProductRepository;
use UniversalParser\Logger\Logger;

class ExcelExporter
{
    private ProductRepository $repository;
    private Logger $logger;
    private string $exportDir;

    public function __construct(ProductRepository $repository, Logger $logger, ?string $exportDir = null)
    {
        $this->repository = $repository;
        $this->logger = $logger;
        $this->exportDir = $exportDir ?? __DIR__ . '/../../exports';

        if (!is_dir($this->exportDir)) {
            mkdir($this->exportDir, 0777, true);
        }
    }

    public function export(?int $limit = null): string
    {
        $this->logger->info("=== Початок експорту в XLSX ===");

        try {
            $products = $this->repository->getAll($limit ?? 10000);
            $totalProducts = count($products);

            if ($totalProducts === 0) {
                throw new \RuntimeException("Немає товарів для експорту");
            }

            $this->logger->info("Товарів для експорту: {$totalProducts}");

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Товари');

            // Заголовки для двомовних даних
            $headers = [
                'A1' => 'ID',
                'B1' => 'Назва (UA)',
                'C1' => 'Название (RU)',
                'D1' => 'Ціна',
                'E1' => 'Ціна стара',
                'F1' => 'Ціна акційна',
                'G1' => 'URL (UA)',
                'H1' => 'URL (RU)',
                'I1' => 'Зображення',
                'J1' => 'Категорія (UA)',
                'K1' => 'Категория (RU)',
                'L1' => 'Артикул',
                'M1' => 'Наявність (UA)',
                'N1' => 'Наличие (RU)',
                'O1' => 'Рейтинг',
                'P1' => 'Опис (UA)',
                'Q1' => 'Описание (RU)',
                'R1' => 'Характеристики (UA)',
                'S1' => 'Характеристики (RU)',
                'T1' => 'Дата створення',
                'U1' => 'Дата оновлення',
            ];

            foreach ($headers as $cell => $value) {
                $sheet->setCellValue($cell, $value);
            }

            // Стилізація заголовків
            $headerStyle = [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ];

            $sheet->getStyle('A1:U1')->applyFromArray($headerStyle);

            // Автоширина колонок
            foreach (range('A', 'U') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Заповнення даними
            $row = 2;
            foreach ($products as $product) {
                $additionalData = !empty($product['additional_data']) 
                    ? json_decode($product['additional_data'], true) 
                    : [];

                // Характеристики українською
                $charsUA = '';
                if (!empty($additionalData['characteristics_ua'])) {
                    $chars = [];
                    foreach ($additionalData['characteristics_ua'] as $key => $value) {
                        $chars[] = "{$key}: {$value}";
                    }
                    $charsUA = implode("\n", $chars);
                }

                // Характеристики російською
                $charsRU = '';
                if (!empty($additionalData['characteristics_ru'])) {
                    $chars = [];
                    foreach ($additionalData['characteristics_ru'] as $key => $value) {
                        $chars[] = "{$key}: {$value}";
                    }
                    $charsRU = implode("\n", $chars);
                }

                $sheet->setCellValue('A' . $row, $product['id']);
                $sheet->setCellValue('B' . $row, $product['name_ua']);
                $sheet->setCellValue('C' . $row, $product['name_ru']);
                $sheet->setCellValue('D' . $row, $product['price']);
                $sheet->setCellValue('E' . $row, $product['price_old']);
                $sheet->setCellValue('F' . $row, $product['price_sale']);
                $sheet->setCellValue('G' . $row, $product['url_ua']);
                $sheet->setCellValue('H' . $row, $product['url_ru']);
                $sheet->setCellValue('I' . $row, $product['image']);
                $sheet->setCellValue('J' . $row, $product['category_ua']);
                $sheet->setCellValue('K' . $row, $product['category_ru']);
                $sheet->setCellValue('L' . $row, $product['sku']);
                $sheet->setCellValue('M' . $row, $product['availability_ua']);
                $sheet->setCellValue('N' . $row, $product['availability_ru']);
                $sheet->setCellValue('O' . $row, $product['rating']);
                $sheet->setCellValue('P' . $row, $product['description_ua']);
                $sheet->setCellValue('Q' . $row, $product['description_ru']);
                $sheet->setCellValue('R' . $row, $charsUA);
                $sheet->setCellValue('S' . $row, $charsRU);
                $sheet->setCellValue('T' . $row, $product['created_at']);
                $sheet->setCellValue('U' . $row, $product['updated_at']);

                // Перенос тексту в ячейках
                $sheet->getStyle('P' . $row)->getAlignment()->setWrapText(true);
                $sheet->getStyle('Q' . $row)->getAlignment()->setWrapText(true);
                $sheet->getStyle('R' . $row)->getAlignment()->setWrapText(true);
                $sheet->getStyle('S' . $row)->getAlignment()->setWrapText(true);

                $row++;

                if ($row % 100 === 0) {
                    $this->logger->info("Оброблено: {$row} рядків");
                }
            }

            // Границі для всіх ячейок
            $sheet->getStyle('A1:V' . ($row - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
            ]);

            // Збереження файлу
            $filename = 'products_multilang_' . date('Y-m-d_H-i-s') . '.xlsx';
            $filepath = $this->exportDir . '/' . $filename;

            $writer = new Xlsx($spreadsheet);
            $writer->save($filepath);

            $this->logger->info("=== Експорт завершено успішно ===");
            $this->logger->info("Файл збережено: {$filepath}");

            return $filepath;

        } catch (\Exception $e) {
            $this->logger->error("Помилка експорту: " . $e->getMessage());
            throw $e;
        }
    }
}
