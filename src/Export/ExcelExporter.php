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
        $this->logger->info("=== Начало экспорта в XLSX ===");

        try {
            // Получение данных из БД
            $products = $this->repository->getAll($limit ?? 10000);
            $totalProducts = count($products);

            if ($totalProducts === 0) {
                throw new \RuntimeException("Нет товаров для экспорта");
            }

            $this->logger->info("Товаров для экспорта: {$totalProducts}");

            // Создание Excel файла
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Товары');

            // Заголовки
            $headers = [
                'A1' => 'ID',
                'B1' => 'Название',
                'C1' => 'Цена',
                'D1' => 'URL',
                'E1' => 'Изображение',
                'F1' => 'Категория',
                'G1' => 'Артикул',
                'H1' => 'Наличие',
                'I1' => 'Рейтинг',
                'J1' => 'Описание',
                'K1' => 'Характеристики',
                'L1' => 'Дата создания',
                'M1' => 'Дата обновления',
            ];

            foreach ($headers as $cell => $value) {
                $sheet->setCellValue($cell, $value);
            }

            // Стилизация заголовков
            $headerStyle = [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12,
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

            $sheet->getStyle('A1:M1')->applyFromArray($headerStyle);

            // Автоширина колонок
            foreach (range('A', 'M') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            // Заполнение данными
            $row = 2;
            foreach ($products as $product) {
                $additionalData = !empty($product['additional_data']) 
                    ? json_decode($product['additional_data'], true) 
                    : [];

                $characteristics = '';
                if (!empty($additionalData['characteristics'])) {
                    $chars = [];
                    foreach ($additionalData['characteristics'] as $key => $value) {
                        $chars[] = "{$key}: {$value}";
                    }
                    $characteristics = implode("\n", $chars);
                }

                $sheet->setCellValue('A' . $row, $product['id']);
                $sheet->setCellValue('B' . $row, $product['name']);
                $sheet->setCellValue('C' . $row, $product['price']);
                $sheet->setCellValue('D' . $row, $product['url']);
                $sheet->setCellValue('E' . $row, $product['image']);
                $sheet->setCellValue('F' . $row, $product['category']);
                $sheet->setCellValue('G' . $row, $product['sku']);
                $sheet->setCellValue('H' . $row, $product['availability']);
                $sheet->setCellValue('I' . $row, $product['rating']);
                $sheet->setCellValue('J' . $row, $product['description']);
                $sheet->setCellValue('K' . $row, $characteristics);
                $sheet->setCellValue('L' . $row, $product['created_at']);
                $sheet->setCellValue('M' . $row, $product['updated_at']);

                // Перенос текста в ячейках
                $sheet->getStyle('J' . $row)->getAlignment()->setWrapText(true);
                $sheet->getStyle('K' . $row)->getAlignment()->setWrapText(true);

                $row++;

                if ($row % 100 === 0) {
                    $this->logger->info("Обработано: {$row} строк");
                }
            }

            // Границы для всех ячеек с данными
            $sheet->getStyle('A1:M' . ($row - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
            ]);

            // Сохранение файла
            $filename = 'products_' . date('Y-m-d_H-i-s') . '.xlsx';
            $filepath = $this->exportDir . '/' . $filename;

            $writer = new Xlsx($spreadsheet);
            $writer->save($filepath);

            $this->logger->info("=== Экспорт завершен успешно ===");
            $this->logger->info("Файл сохранен: {$filepath}");

            return $filepath;

        } catch (\Exception $e) {
            $this->logger->error("Ошибка экспорта: " . $e->getMessage());
            throw $e;
        }
    }

    public function exportByCategory(string $category): string
    {
        $this->logger->info("=== Экспорт товаров категории: {$category} ===");
        
        // Можно расширить для фильтрации по категории
        return $this->export();
    }
}

