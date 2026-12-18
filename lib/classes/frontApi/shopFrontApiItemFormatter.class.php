<?php

class shopFrontApiItemFormatter extends shopFrontApiFormatter
{
    public $fields;
    protected $product_fields = null;

    public function format($item)
    {
        $schema = [
            'id' => 'integer',
            'product_id' => 'integer',
            'sku_id' => 'integer',
            'service_id' => 'integer',
            'service_variant_id' => 'integer',
            'parent_id' => 'integer',
            'price' => 'number',
            'total_discount' => 'number',
            'quantity' => 'number',
            'name' => 'string',
            'create_datetime' => 'string',
            'type' => 'string',
            'image' => 'object',
            'product' => 'object',
            'service' => 'object',
        ];
        if (ifset($item, 'type', null) === 'product' && !empty($item['image_id']) && !empty($item['product_id'])) {
            $item['image'] = $this->formatImage($item);
        }
        $item = self::formatFieldsToType($item, $schema);
        return array_intersect_key($item, $schema);
    }

    protected function formatImage(array $item)
    {
        $image = [
            'id' => $item['image_id'],
            'product_id' => $item['product_id'],
            'filename' => ifset($item, 'image_filename', ''),
            'ext' => ifset($item, 'ext', ''),
        ];
        $config = wa('shop')->getConfig();
        return [
            'thumb_url' => self::urlToAbsolute(shopImage::getUrl($image, $config->getImageSize('thumb'))),
            'crop_url' => self::urlToAbsolute(shopImage::getUrl($image, $config->getImageSize('crop'))),
            'big_url' => self::urlToAbsolute(shopImage::getUrl($image, $config->getImageSize('big'))),
        ];
    }
}
