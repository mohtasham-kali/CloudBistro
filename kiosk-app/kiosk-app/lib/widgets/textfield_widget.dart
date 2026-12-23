import 'package:flutter/material.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import '../theme/colors.dart';
import '../theme/text_styles.dart';

class TextFieldWidget extends StatefulWidget {
  const TextFieldWidget({
    super.key,
    this.controller,
    this.validator,
    this.obsecure,
    this.keyboardType,
    this.onTap,
    this.prefixIcon,
    this.suffixIcon,
    this.isSuffixIcon,
    this.enabled,
  });

  final TextEditingController? controller;
  final String? Function(String?)? validator;
  final bool? obsecure;
  final TextInputType? keyboardType;
  final void Function()? onTap;
  final Widget? prefixIcon;
  final bool? enabled;
  final bool? isSuffixIcon;
  final Widget? suffixIcon;

  @override
  State<TextFieldWidget> createState() => _TextFieldWidgetState();
}

class _TextFieldWidgetState extends State<TextFieldWidget> {
  @override
  Widget build(BuildContext context) {
    return TextFormField(
      style: RegularStyles.s32s,
      autovalidateMode: AutovalidateMode.onUserInteraction,
      obscureText: widget.obsecure ?? false,
      cursorColor: AppColors.secondaryColor,
      controller: widget.controller,
      keyboardType: widget.keyboardType,
      enabled: widget.enabled,
      decoration: InputDecoration(
        prefixIcon: widget.prefixIcon,
        suffixIcon:
            widget.isSuffixIcon == true ? widget.suffixIcon : const SizedBox(),
        prefix: SizedBox(width: 10.w),
        border: OutlineInputBorder(
          borderSide: const BorderSide(color: AppColors.borderColor),
          borderRadius: BorderRadius.circular(16.r),
        ),
        enabledBorder: OutlineInputBorder(
          borderSide: const BorderSide(color: AppColors.borderColor),
          borderRadius: BorderRadius.circular(16.r),
        ),
        focusedBorder: OutlineInputBorder(
          borderSide: const BorderSide(color: AppColors.primaryColor),
          borderRadius: BorderRadius.circular(16.r),
        ),
        hintStyle: RegularStyles.s32g,
      ),
      validator: widget.validator,
    );
  }
}
