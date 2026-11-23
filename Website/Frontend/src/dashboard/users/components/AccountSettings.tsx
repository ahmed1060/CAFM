import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { Text, VStack } from "@chakra-ui/react";
import { useWatch } from "react-hook-form";
import type { Control, UseFormRegister, FieldErrors } from "react-hook-form";
import type { UpdateUserPayload } from "../types/users.types";
import { PasswordInput } from "@/core/components/ui/form/password-input";
import { useTranslation } from "react-i18next";

interface AccountSettingsProps {
  register: UseFormRegister<UpdateUserPayload>;
  control: Control<UpdateUserPayload>;
  errors: FieldErrors<UpdateUserPayload>;
  isEditMode?: boolean;
}

export default function AccountSettings({
  register,
  control,
  errors,
  isEditMode = false,
}: AccountSettingsProps) {
  const password = useWatch({
    control,
    name: "password",
  });
  const { t } = useTranslation("users");
  return (
    <BaseCard
      title={t("add_user.account_settings.title", {
        defaultValue: "Account Settings",
      })}
      rounded="xl"
    >
      <VStack align="stretch" gap="4">
        <BaseField
          label={
            isEditMode
              ? t("add_user.account_settings.password_edit", {
                  defaultValue: "New Password (leave blank to keep current)",
                })
              : t("add_user.account_settings.password", {
                  defaultValue: "Initial Password *",
                })
          }
          error={errors.password?.message}
        >
          <PasswordInput
            {...register("password", {
              required: isEditMode
                ? false
                : t("add_user.account_settings.password_error", {
                    defaultValue: "Password is required",
                  }),
              minLength: {
                value: 8,
                message: t("add_user.account_settings.password_min", {
                  defaultValue: "Minimum 8 characters",
                }),
              },
            })}
            placeholder={
              isEditMode
                ? t("add_user.account_settings.password_placeholder_edit", {
                    defaultValue: "Enter new password (optional)",
                  })
                : t("add_user.account_settings.password_placeholder", {
                    defaultValue: "Enter temporary password",
                  })
            }
            borderRadius="lg"
            variant="outline"
          />
          {isEditMode && (
            <Text fontSize="xs" color="fg.muted" mt="1">
              {t("add_user.account_settings.password_hint", {
                defaultValue: "Leave blank to keep the existing password.",
              })}
            </Text>
          )}
        </BaseField>

        {(password || !isEditMode) && (
          <BaseField
            label={t("add_user.account_settings.confirm_password", {
              defaultValue: "Confirm Password *",
            })}
            error={errors.password_confirmation?.message}
          >
            <PasswordInput
              {...register("password_confirmation", {
                required: password
                  ? t("add_user.account_settings.confirm_password_error", {
                      defaultValue: "Please confirm your password",
                    })
                  : false,
                validate: (value) =>
                  value === password ||
                  t("add_user.account_settings.passwords_match_error", {
                    defaultValue: "Passwords do not match",
                  }),
              })}
              placeholder={t(
                "add_user.account_settings.confirm_password_placeholder",
                { defaultValue: "Confirm password" },
              )}
              borderRadius="lg"
              variant="outline"
            />
          </BaseField>
        )}
      </VStack>
    </BaseCard>
  );
}
