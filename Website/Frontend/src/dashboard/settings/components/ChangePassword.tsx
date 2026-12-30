import { useTranslation } from "react-i18next";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseField from "@/core/components/ui/form/BaseField";
import { Button, HStack, Stack, VStack } from "@chakra-ui/react";
import { useForm, type SubmitHandler } from "react-hook-form";
import { LuKey } from "react-icons/lu";
import { useChangePasswordMutation } from "@/dashboard/auth/hooks/auth.hooks";
import { PasswordInput } from "@/core/components/ui/form/password-input";

export default function ChangePassword() {
  const { t } = useTranslation("settings");
  interface UserPasswordsFormInputs {
    currentPassword: string;
    newPassword: string;
    confirmedPassword: string;
  }
  const {
    register,
    handleSubmit,
    getValues,
    formState: { errors },
  } = useForm<UserPasswordsFormInputs>();

  const { mutate: changePassword, isPending: isUpdating } =
    useChangePasswordMutation();

  const onSubmit: SubmitHandler<UserPasswordsFormInputs> = (data) => {
    changePassword({
      current_password: data.currentPassword,
      password: data.newPassword,
      password_confirmation: data.confirmedPassword,
    });
  };

  return (
    <BaseCard
      title={
        <HStack>
          <LuKey />
          {t("password.title")}
        </HStack>
      }
      p="2"
      borderRadius="xl"
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <VStack pt="4">
          <Stack direction={{ base: "column", md: "row" }} w="100%" gap="5">
            <BaseField
              label={t("password.current")}
              invalid={!!errors.currentPassword?.message}
              error={errors.currentPassword?.message}
            >
              <PasswordInput
                flex="1"
                borderRadius="lg"
                variant="subtle"
                {...register("currentPassword", {
                  required: t("password.current_required"),
                  minLength: {
                    value: 8,
                    message: t("password.min"),
                  },
                })}
              />
            </BaseField>

            <BaseField
              invalid={!!errors.newPassword?.message}
              error={errors.newPassword?.message}
              label={t("password.new")}
            >
              <PasswordInput
                flex="1"
                borderRadius="lg"
                variant="subtle"
                {...register("newPassword", {
                  required: t("password.new_required"),
                  // The backend's rule, the same on web and mobile: at least 8
                  // characters (P1-23, FRM-07). The server's 422 message shows if it
                  // ever asks for more.
                  minLength: {
                    value: 8,
                    message: t("password.min"),
                  },
                })}
              />
            </BaseField>
          </Stack>

          <Stack direction={{ base: "column", md: "row" }} w="100%" gap="5" alignItems="start">
            <BaseField
              invalid={!!errors.confirmedPassword?.message}
              error={errors.confirmedPassword?.message}
              label={t("password.confirm")}
            >
              <PasswordInput
                flex="1"
                borderRadius="lg"
                variant="subtle"
                {...register("confirmedPassword", {
                  required: t("password.confirm_required"),
                  validate: (value) =>
                    value === getValues("newPassword") ||
                    t("password.mismatch"),
                })}
              />
            </BaseField>
            <BaseField transform={{ md: "translateY(20px)" }}>
              <Button type="submit" loading={isUpdating} w="100%">
                {t("password.title")}
              </Button>
            </BaseField>
          </Stack>
        </VStack>
      </form>
    </BaseCard>
  );
}
