import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

/// The pictures of a corrective request, at every status (CC-36): the ones it
/// was raised with and the ones added when the work was finished. Tapping one
/// opens it. Nothing is drawn when there are none.
class RequestPhotos extends StatelessWidget {
  final List<RequestMedia>? media;
  final EdgeInsetsGeometry padding;

  const RequestPhotos({
    super.key,
    required this.media,
    this.padding = EdgeInsets.zero,
  });

  static List<String> urls(List<RequestMedia>? media) => [
    for (final item in media ?? const <RequestMedia>[])
      if (item.fileUrl?.isNotEmpty == true) item.fileUrl!,
  ];

  @override
  Widget build(BuildContext context) {
    final photos = urls(media);
    if (photos.isEmpty) return const SizedBox.shrink();

    return Padding(
      padding: padding,
      child: CardView(
        elevation: 1,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              AppLocalizations.of(context)!.photos,
              style: const TextStyle(
                color: AppColors.textSecondary,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 12),
            GridView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 3,
                crossAxisSpacing: 8,
                mainAxisSpacing: 8,
              ),
              itemCount: photos.length,
              itemBuilder: (context, index) => GestureDetector(
                onTap: () => _showPreview(context, photos[index]),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: CachedNetworkImage(
                    imageUrl: photos[index],
                    fit: BoxFit.cover,
                    placeholder: (_, __) => Container(
                      color: AppColors.gray100,
                      child: const Center(
                        child: CircularProgressIndicator(strokeWidth: 2),
                      ),
                    ),
                    errorWidget: (_, __, ___) => Container(
                      color: AppColors.gray100,
                      child: const Icon(
                        Icons.broken_image_outlined,
                        color: AppColors.textSecondary,
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showPreview(BuildContext context, String url) {
    showDialog(
      context: context,
      builder: (context) => Dialog(
        insetPadding: const EdgeInsets.all(16),
        child: InteractiveViewer(
          child: CachedNetworkImage(
            imageUrl: url,
            fit: BoxFit.contain,
            placeholder: (_, __) => const SizedBox(
              height: 200,
              child: Center(child: CircularProgressIndicator()),
            ),
            errorWidget: (_, __, ___) => const SizedBox(
              height: 200,
              child: Icon(Icons.broken_image_outlined, size: 48),
            ),
          ),
        ),
      ),
    );
  }
}
