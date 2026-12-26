import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { Box, HStack, Input } from "@chakra-ui/react";
import type { UseFormRegister, FieldErrors } from "react-hook-form";
import type { UpdateUserPayload } from "../types/users.types";
import { useTranslation } from "react-i18next";

interface PersonalInformationProps {
  register: UseFormRegister<UpdateUserPayload>;
  errors: FieldErrors<UpdateUserPayload>;
  isEditMode?: boolean;
}

export default function PersonalInformation({
  register,
  errors,
  isEditMode = false,
}: PersonalInformationProps) {
  const { t } = useTranslation("users");
  const r = isEditMode ? {} : undefined;

  return (
    <BaseCard title={t("add_user.personal_information.title")} rounded="xl">
      <Box spaceY="4" pt="4">
        <HStack gap={{ base: "4", md: "10" }} align="start" flexDirection={{ base: "column", md: "row" }}>
          <BaseField
            label={
              isEditMode
                ? t("add_user.personal_information.first_name")
                : t("add_user.personal_information.first_name_required")
            }
            error={errors.first_name?.message}
          >
            <Input
              {...register(
                "first_name",
                r ?? {
                  required: t("add_user.personal_information.first_name_error"),
                },
              )}
              placeholder={t(
                "add_user.personal_information.first_name_placeholder",
              )}
              borderRadius="lg"
              variant="outline"
              type="text"
            />
          </BaseField>
          <BaseField
            label={t("add_user.personal_information.middle_name")}
            error={errors.middle_name?.message}
          >
            <Input
              {...register("middle_name")}
              placeholder={t(
                "add_user.personal_information.middle_name_placeholder",
              )}
              borderRadius="lg"
              variant="outline"
              type="text"
            />
          </BaseField>
          <BaseField
            label={
              isEditMode
                ? t("add_user.personal_information.last_name")
                : t("add_user.personal_information.last_name_required")
            }
            error={errors.last_name?.message}
          >
            <Input
              {...register(
                "last_name",
                r ?? {
                  required: t("add_user.personal_information.last_name_error"),
                },
              )}
              placeholder={t(
                "add_user.personal_information.last_name_placeholder",
              )}
              borderRadius="lg"
              variant="outline"
              type="text"
            />
          </BaseField>
        </HStack>
        <HStack gap={{ base: "4", md: "10" }} align="start" flexDirection={{ base: "column", md: "row" }}>
          <BaseField
            label={
              isEditMode
                ? t("add_user.personal_information.email")
                : t("add_user.personal_information.email_required")
            }
            error={errors.email?.message}
          >
            <Input
              {...register(
                "email",
                r ?? {
                  required: t("add_user.personal_information.email_error"),
                  pattern: {
                    value: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                    message: t("add_user.personal_information.email_invalid"),
                  },
                },
              )}
              placeholder={t("add_user.personal_information.email_placeholder")}
              borderRadius="lg"
              variant="outline"
              type="email"
            />
          </BaseField>
          <BaseField
            label={
              isEditMode
                ? t("add_user.personal_information.phone")
                : t("add_user.personal_information.phone_required")
            }
            error={errors.phone?.message}
          >
            <Input
              {...register(
                "phone",
                r ?? {
                  required: t("add_user.personal_information.phone_error"),
                },
              )}
              placeholder={t("add_user.personal_information.phone_placeholder")}
              borderRadius="lg"
              variant="outline"
              type="tel"
            />
          </BaseField>
        </HStack>
      </Box>
    </BaseCard>
  );
}
