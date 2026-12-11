import 'package:flutter/material.dart';

class Category {
  const Category(this.key, this.label, this.icon, this.color);

  final String key;
  final String label;
  final IconData icon;
  final Color color;
}

const categories = <Category>[
  Category('food', 'مطاعم ومقاهي', Icons.restaurant, Color(0xFFE07A5F)),
  Category('groceries', 'بقالة', Icons.local_grocery_store, Color(0xFF3D9970)),
  Category('transport', 'وقود ومواصلات', Icons.local_gas_station, Color(0xFF4A6FA5)),
  Category('utilities', 'فواتير وخدمات', Icons.bolt, Color(0xFFD4A017)),
  Category('shopping', 'تسوق', Icons.shopping_bag, Color(0xFF9B5DE5)),
  Category('health', 'صحة', Icons.local_pharmacy, Color(0xFFD64550)),
  Category('office', 'مستلزمات عمل', Icons.work_outline, Color(0xFF00897B)),
  Category('other', 'أخرى', Icons.receipt_long, Color(0xFF7D8590)),
];

Category categoryFor(String key) =>
    categories.firstWhere((c) => c.key == key, orElse: () => categories.last);
