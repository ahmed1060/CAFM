import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/core/routes/reload_on_return.dart';

int _reloads = 0;

class _Router extends RootStackRouter {
  @override
  List<AutoRoute> get routes => [
        AutoRoute(
          page: PageInfo('Home', builder: (_) => const _Home()),
          initial: true,
        ),
        AutoRoute(page: PageInfo('Order', builder: (_) => const Text('order'))),
      ];
}

class _Home extends StatefulWidget {
  const _Home();

  @override
  State<_Home> createState() => _HomeState();
}

class _HomeState extends State<_Home> with ReloadOnReturn {
  @override
  void reload() => _reloads++;

  @override
  Widget build(BuildContext context) => const Text('home');
}

void main() {
  testWidgets('home loads again when the order page over it closes', (tester) async {
    _reloads = 0;
    final router = _Router();
    await tester.pumpWidget(MaterialApp.router(routerConfig: router.config()));
    await tester.pumpAndSettle();
    expect(find.text('home'), findsOneWidget);
    expect(_reloads, 0);

    router.push(const PageRouteInfo<void>('Order'));
    await tester.pumpAndSettle();
    expect(find.text('order'), findsOneWidget);
    expect(_reloads, 0);

    // What the message after finishing an order does.
    router.replaceAll([const PageRouteInfo<void>('Home')]);
    await tester.pumpAndSettle();
    expect(find.text('home'), findsOneWidget);
    expect(_reloads, 1);
  });
}
