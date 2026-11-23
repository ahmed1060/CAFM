import 'package:geolocator/geolocator.dart';
import 'package:injectable/injectable.dart';

abstract class LocationGateway {
  Future<bool> checkLocationEnabled();

  Future<Position> getLocation();

  Future<Position?> getLastLocation();

  Future<bool> checkLocationPermission();
}

@LazySingleton(as: LocationGateway)
class LocationGatewayImpl extends LocationGateway {
  LocationGatewayImpl();

  @override
  Future<bool> checkLocationEnabled() async {
    final isEnabled = await Geolocator.isLocationServiceEnabled();
    if (!isEnabled) {
      await Geolocator.openLocationSettings();
    }
    return isEnabled;
  }

  @override
  Future<Position> getLocation() async {
    bool serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) {
      return Future.error('Location services are disabled.');
    }
    LocationPermission permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
      if (permission == LocationPermission.denied) {
        // Permissions are denied, next time you could try
        // requesting permissions again (this is also where
        // Android's shouldShowRequestPermissionRationale
        // returned true. According to Android guidelines
        // your App should show an explanatory UI now.
        return Future.error('Location permissions are denied');
      }
    }
    if (permission == LocationPermission.deniedForever) {
      // Permissions are denied forever, handle appropriately.
      return Future.error('Location permissions are permanently denied, we cannot request permissions.');
    }
    return await Geolocator.getCurrentPosition();
  }

  @override
  Future<Position?> getLastLocation() async {
    Position? location;
    try {
      location = await Geolocator.getLastKnownPosition();
    } catch (_) {}
    return location;
  }

  @override
  Future<bool> checkLocationPermission() async {
    final permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      // await Geolocator.openAppSettings();
      return false;
    } else if (permission == LocationPermission.deniedForever) {
      //  await Geolocator.openAppSettings();
      return false;
    }
    return true;
  }
}
