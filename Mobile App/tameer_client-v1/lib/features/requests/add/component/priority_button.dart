
import 'package:flutter/material.dart';
import 'package:tameer_client/core/utils/enums.dart';

class PriorityButton extends StatelessWidget {
  final WorkOrderPriorityEnum priorityEnum;
  final String label;
  final bool isSelected;
  final VoidCallback onTap;

  const PriorityButton({
    super.key,
    required this.priorityEnum,
    required this.label,
    required this.isSelected,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 12),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFECFDF5) : Colors.white,
          border: Border.all(
            color: isSelected ? const Color(0xFF0D9488) : const Color(0xFFE5E7EB),
            width: isSelected ? 2 : 1,
          ),
          borderRadius: BorderRadius.circular(8),
        ),
        child: Text(
          label,
          textAlign: TextAlign.center,
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.w500,
            color: isSelected ? const Color(0xFF0D9488) : const Color(0xFF374151),
          ),
        ),
      ),
    );
  }
}