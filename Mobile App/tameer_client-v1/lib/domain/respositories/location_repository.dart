import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';
import 'package:injectable/injectable.dart';

import '../gateways/remote/location_gateway.dart';

abstract class LocationRepository {
  Future<Position> getLocation();

  Future<bool> getPermissionLocation();

  Future<Position?> getLastLocation();

Future<Placemark> getMyAddress(Position position, String localeIdentifier);
}

@LazySingleton(as: LocationRepository)
class LocationRepositoryImpl extends LocationRepository {
  final LocationGateway _locationGateway;

  LocationRepositoryImpl(
    this._locationGateway,
  );

  @override
  Future<Position> getLocation() async {
    final Position location =  await _locationGateway.getLocation();
    if(location.isMocked) return throw Exception("Mocked Location");
    return location;
  }

  @override
  Future<bool> getPermissionLocation() async {
    final permission = await _locationGateway.checkLocationPermission();
    return permission;
  }

  @override
  Future<Position?> getLastLocation() async {
    Position? position;
    try {
      position = await _locationGateway.getLastLocation();
      if (position == null) {
        return await _locationGateway.getLocation();
      }
    } catch (_) {}
    return position;
  }

  @override
  Future<Placemark> getMyAddress(
      Position location, String localeIdentifier) async {
    setLocaleIdentifier(localeIdentifier);
    List<Placemark> Placemarks =
        await placemarkFromCoordinates(location.latitude, location.longitude);
    return Placemarks[0];
  }
}
