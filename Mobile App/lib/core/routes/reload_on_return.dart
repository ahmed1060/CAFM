import 'package:auto_route/auto_route.dart';
import 'package:flutter/widgets.dart';

/// Loads a home page again when the pages opened over it are closed.
///
/// Finishing, holding or creating an order goes back to the same home page, which kept the old
/// statuses until it was pulled down.
mixin ReloadOnReturn<T extends StatefulWidget> on State<T> {
  RoutingController? _root;
  bool _covered = false;

  /// Asks for the page's data again.
  void reload();

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final root = AutoRouter.of(context).root;
    if (identical(root, _root)) return;
    _root?.removeListener(_onRouteChanged);
    _root = root..addListener(_onRouteChanged);
  }

  void _onRouteChanged() {
    final covered = (_root?.stackData.length ?? 1) > 1;
    if (_covered && !covered && mounted) reload();
    _covered = covered;
  }

  @override
  void dispose() {
    _root?.removeListener(_onRouteChanged);
    super.dispose();
  }
}
