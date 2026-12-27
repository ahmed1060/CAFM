import { Button, Heading, Stack, Text } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { useSearchParams } from "react-router";
import { applyServerErrors, errorStatus, fieldErrors } from "@/core/api/serverErrors";
import BaseField from "@/core/components/ui/form/BaseField";
import { PasswordInput } from "@/core/components/ui/form/password-input";
import PasswordNotice from "../components/PasswordNotice";
import { useResetPasswordMutation } from "../hooks/auth.hooks";

type NewPasswordInputs = { password: string; password_confirmation: string };

/** Opens from the link in the "Reset your password" and "Your account has been activated" emails. */
const ResetPasswordPage = () => {
  const { t } = useTranslation("auth");
  const [params] = useSearchParams();
  const email = params.get("email") ?? "";
  const token = params.get("token") ?? "";
  const { mutate, isPending, isSuccess, error } = useResetPasswordMutation();
  const {
    register,
    handleSubmit,
    getValues,
    setError,
    formState: { errors },
  } = useForm<NewPasswordInputs>();

  if (isSuccess) {
    return (
      <PasswordNotice
        title={t("reset.done_title")}
        text={t("reset.done_text")}
        action={{ label: t("back_to_login"), to: "/login" }}
      />
    );
  }

  // A 422 that names no password field is about the link itself: used, expired or replaced.
  const linkRefused =
    errorStatus(error) === 422 && !fieldErrors(error).password;
  if (!email || !token || linkRefused) {
    return (
      <PasswordNotice
        title={t("reset.dead_title")}
        text={t("reset.dead_text")}
        action={{ label: t("reset.ask_again"), to: "/forgot-password" }}
      />
    );
  }

  const onSubmit = (data: NewPasswordInputs) =>
    mutate(
      { email, reset_token: token, ...data },
      { onError: (e) => applyServerErrors(e, setError) },
    );

  return (
    <form noValidate onSubmit={handleSubmit(onSubmit)}>
      <Stack gap={4}>
        <Stack gap={1}>
          <Heading size="lg" color="gray.800">
            {t("reset.title")}
          </Heading>
          <Text color="gray.600" fontSize="sm">
            {t("reset.text")}{" "}
            <Text as="bdi" fontWeight="medium">
              {email}
            </Text>
          </Text>
        </Stack>
        <BaseField
          label={t("reset.password")}
          error={errors.password?.message}
          helperText={t("errors.password_short")}
        >
          <PasswordInput
            autoComplete="new-password"
            {...register("password", {
              required: t("errors.password_required"),
              // The server's rule (P1-23): at least 8 characters.
              minLength: { value: 8, message: t("errors.password_short") },
            })}
          />
        </BaseField>
        <BaseField label={t("reset.confirm")} error={errors.password_confirmation?.message}>
          <PasswordInput
            autoComplete="new-password"
            {...register("password_confirmation", {
              required: t("errors.confirm_required"),
              validate: (value) =>
                value === getValues("password") || t("errors.confirm_mismatch"),
            })}
          />
        </BaseField>
        {error && !errors.password && (
          <Text role="alert" color="red.600" fontSize="sm">
            {t(errorStatus(error) === 429 ? "errors.too_many" : "errors.failed")}
          </Text>
        )}
        <Button type="submit" loading={isPending} colorPalette="brand">
          {t("reset.submit")}
        </Button>
      </Stack>
    </form>
  );
};

export default ResetPasswordPage;
