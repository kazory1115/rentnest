export function formatPrice(price) {
  if (price === null || price === undefined) {
    return 'N/A';
  }
  // 使用 Intl.NumberFormat 進行國際化數字格式化
  // 'zh-TW' 指定台灣的語系，會自動處理千分位
  return new Intl.NumberFormat('zh-TW').format(price);
}

export function thousandFormatPrice(price) {
  if (price === null || price === undefined) {
    return 'N/A';
  }
  // 使用 Intl.NumberFormat 進行國際化數字格式化
  // 'zh-TW' 指定台灣的語系，會自動處理千分位
  price = Math.round(price / 10000);
  return new Intl.NumberFormat('zh-TW').format(price);
}
