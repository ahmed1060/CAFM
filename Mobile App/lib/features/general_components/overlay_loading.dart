import 'package:flutter/material.dart' hide ModalBottomSheetRoute;

import 'package:tameer_client/core/theme/app_colors.dart';


class LoadingOverlay {
  OverlayEntry? _overlayEntry;

  LoadingOverlay();

  void show(BuildContext context) {
    if (_overlayEntry == null) {
      _overlayEntry = OverlayEntry(
        // replace with your own layout
        builder: (context) =>  ColoredBox(
          color:  const Color.fromARGB(255, 240, 244, 248).withOpacity(0.5),
          child: const Center(
            child: CircularProgressIndicator(
              valueColor:  AlwaysStoppedAnimation(AppColors.textPrimary),
            ),
          ),
        ),
      );
      Overlay.of(context).insert(_overlayEntry!);
    }
  }

  void hide() {
    if (_overlayEntry != null) {
      _overlayEntry?.remove();
      _overlayEntry = null;
    }
  }
}
