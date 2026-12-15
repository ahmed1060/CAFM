import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/manager/ppm_plans_response.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';

// P1-32 (contract C4): PPM plans, PPM orders and supervisor tasks carry their department.
void main() {
  const department = {
    'id': 4,
    'name': {'en': 'Mechanical', 'ar': 'ميكانيكا'},
    'code': 'MEC',
    'class': 'hard',
  };

  test('a PPM plan reads its department', () {
    final plan = PpmPlan.fromJson({'id': 1, 'department': department});

    expect(plan.department?.id, 4);
    expect(plan.department?.name?.ar, 'ميكانيكا');
    expect(plan.department?.serviceClass, 'hard');
  });

  test('a PPM order reads its department, and a name given as one string', () {
    final order = Order.fromJson({
      'id': 2,
      'department': {'id': 5, 'name': 'Cleaning', 'code': 'CLN', 'class': 'soft'},
    });

    expect(order.department?.id, 5);
    expect(order.department?.name?.en, 'Cleaning');
    expect(order.department?.code, 'CLN');
  });

  test('a supervisor task reads its department; none is fine', () {
    expect(Task.fromJson({'id': 3, 'department': department}).department?.code, 'MEC');
    expect(Task.fromJson({'id': 3}).department, isNull);
  });
}
