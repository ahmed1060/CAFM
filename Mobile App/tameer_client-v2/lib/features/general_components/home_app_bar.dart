import 'package:flutter/material.dart';

import '../../core/utils/app_images.dart';

 buildHomeAppBar(BuildContext context, {String? title}){
   return AppBar(
       toolbarHeight: title != null? 80 : 50,
       title:  Column(
         children: [
           const SizedBox(height: 10,),
           Image.asset(
             AppImages.imgLogo,
             height: 40,
           ),
           if(title != null)
           Text(title)
         ],
       ),
   );
 }