import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/requests/request_order.dart';
import 'package:tameer_client/domain/entities/tasks/task_response.dart';
import 'package:tameer_client/features/requests/details/request_photos.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

// CC-36: the pictures a request was raised with are shown at every status.
void main() {
  const leak = {'id': 1, 'file_url': 'https://files.test/leak.jpg'};

  test('the technician\'s work and the assign page read the pictures', () {
    for (final status in [2, 3, 4, 5, 6, 7, 8]) {
      final order = Order.fromJson({
        'id': 9,
        'status': status,
        'media': [leak],
      });
      expect(RequestPhotos.urls(order.media), ['https://files.test/leak.jpg']);
      // Opened offline, from the copy the phone keeps.
      expect(RequestPhotos.urls(Order.fromJson(order.toJson()).media), [
        'https://files.test/leak.jpg',
      ]);
    }

    final task = TaskResponse.fromJson({
      'task': {
        'id': 9,
        'status': 1,
        'media': [leak],
      },
    }).task;
    expect(RequestPhotos.urls(task?.media), ['https://files.test/leak.jpg']);
  });

  test('an answer without pictures, or with an empty address, has none', () {
    expect(RequestPhotos.urls(Order.fromJson({'id': 9}).media), isEmpty);
    expect(
      RequestPhotos.urls(const [
        RequestMedia(id: 1),
        RequestMedia(id: 2, fileUrl: ''),
      ]),
      isEmpty,
    );
  });

  Widget page(List<RequestMedia>? media) => MaterialApp(
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    home: Scaffold(body: RequestPhotos(media: media)),
  );

  testWidgets('nothing is drawn when there are none', (tester) async {
    await tester.pumpWidget(page(const []));
    expect(find.text('Photos'), findsNothing);
    expect(find.byType(CachedNetworkImage), findsNothing);
  });
}
