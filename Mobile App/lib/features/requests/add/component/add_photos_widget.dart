import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
import 'package:image_picker/image_picker.dart';
import 'dart:io';

import '../../bloc/request_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

/// Photos are scaled down and compressed on the phone before upload (MOB-20, P1-40):
/// a 12 MB camera photo becomes a few hundred KB.
const int photoQuality = 70;
const double photoMaxSide = 1920;

class AddPhotosWidget extends StatefulWidget {
  const AddPhotosWidget({super.key});

  @override
  State<AddPhotosWidget> createState() => _AddPhotosWidgetState();
}

class _AddPhotosWidgetState extends State<AddPhotosWidget> {
  final ImagePicker _picker = ImagePicker();
  File? _imageFile;

  // Camera
  Future<void> pickFromCamera() async {
    final XFile? photo = await _picker.pickImage(
      source: ImageSource.camera,
      imageQuality: photoQuality,
      maxWidth: photoMaxSide,
      maxHeight: photoMaxSide,
    );
    if (photo != null) {
      context.read<RequestBloc>().add(
        UploadRequestPhotoEvent(File(photo.path)),
      );
    }
  }

  // Gallery
  Future<void> pickFromGallery() async {
    final XFile? photo = await _picker.pickImage(
      source: ImageSource.gallery,
      imageQuality: photoQuality,
      maxWidth: photoMaxSide,
      maxHeight: photoMaxSide,
    );
    if (photo != null) {
      context.read<RequestBloc>().add(
        UploadRequestPhotoEvent(File(photo.path)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return BlocListener<RequestBloc, RequestState>(
      listener: _listenToRequestBloc,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            AppLocalizations.of(context)!.addPhotos,
            style: TextStyle(
              fontSize: 15.sp,
              fontWeight: FontWeight.w600,
              color: AppColors.textLabel,
            ),
          ),
          const SizedBox(height: 12),
          InkWell(
            onTap: () {
              showImageSourceDialog(context);
              // Handle photo upload
            },
            borderRadius: BorderRadius.circular(8),
            child: Container(
              padding: const EdgeInsets.symmetric(vertical: 20),
              decoration: BoxDecoration(
                border: Border.all(
                  color: AppColors.border,
                  style: BorderStyle.solid,
                ),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Column(
                children: [
                  _imageFile != null
                      ? Image.file(
                          _imageFile!,
                          width: 250,
                          height: 250,
                          fit: BoxFit.fill,
                        )
                      : const Icon(
                          Icons.photo_camera_outlined,
                          size: 48,
                          color: AppColors.textTertiary,
                        ),
                  const SizedBox(height: 12),
                  Text(
                    AppLocalizations.of(context)!.tapToUpload,
                    style: TextStyle(
                      fontSize: 15.sp,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  void showImageSourceDialog(BuildContext context) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: 5),
              const SizedBox(width: 100, child: Divider(thickness: 3)),
              const SizedBox(height: 10),
              ListTile(
                leading: const Icon(Icons.camera_alt, color: AppColors.textSecondary),
                title: Text(AppLocalizations.of(context)!.capture_image),
                onTap: () {
                  Navigator.pop(context);
                  pickFromCamera(); // function
                },
              ),
              ListTile(
                leading: const Icon(Icons.photo, color: AppColors.textSecondary),
                title: Text(AppLocalizations.of(context)!.open_gallery),
                onTap: () {
                  Navigator.pop(context);
                  pickFromGallery(); // function
                },
              ),
              const SizedBox(height: 20),
            ],
          ),
        );
      },
    );
  }

  void _listenToRequestBloc(BuildContext context, RequestState state) {
    if (state is PhotoRequestUploaded) {
      setState(() {
        _imageFile = state.file;
      });
    }
  }
}
