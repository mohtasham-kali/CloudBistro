import 'package:flutter/material.dart';

class Utils {
  static double calculateWidth({
    required BuildContext context,
    required int index,
    required int totalSwitches,
    List<double>? customWidths,
    required double minWidth,
  }) {
    final double extraWidth = 0.10 * totalSwitches;
    final double screenWidth = MediaQuery.of(context).size.width;
    return customWidths != null
        ? customWidths[index]
        : ((totalSwitches + extraWidth) * minWidth < screenWidth
            ? minWidth
            : screenWidth / (totalSwitches + extraWidth));
  }

  static double calculateHeight({
    required BuildContext context,
    required int index,
    required int totalSwitches,
    List<double>? customHeights,
    required double minHeight,
  }) {
    final double extraHeight = 0.10 * totalSwitches;
    final double screenHeight = MediaQuery.of(context).size.height;
    return customHeights != null
        ? customHeights[index]
        : ((totalSwitches + extraHeight) * minHeight < screenHeight
            ? minHeight
            : screenHeight / (totalSwitches + extraHeight));
  }
}
