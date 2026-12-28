import { Button, Heading, Input, Stack, Text } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import { useTranslation } from "react-i18next";
import { Link } from "react-router";
import { errorStatus } from "@/core/api/serverErrors";
import BaseField from "@/core/components/ui/form/BaseField";
import PasswordNotice from "../components/PasswordNotice";
import { useForgotPasswordMutation } from "../hooks/auth.hooks";
import type { ForgotPasswordVariables } from "../types/auth.types";

const ForgotPasswordPage = () => {
  const { t } = useTranslation("auth");
  const { mutate, isPending, isSuccess, error } = useForgotPasswordMutation();
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<ForgotPasswordVariables>();

  if (isSuccess) {
    return (
      <PasswordNotice
        title={t("forgot.sent_title")}
        text={t("forgot.sent_text")}
        action={{ label: t("back_to_login"), to: "/login" }}
      />
    );
  }

  return (
    <form noValidate onSubmit={handleSubmit((data) => mutate(data))}>
      <Stack gap={4}>
        <Stack gap={1}>
          <Heading size="lg" color="gray.800">
            {t("forgot.title")}
          </Heading>
          <Text color="gray.600" fontSize="sm">
            {t("forgot.text")}
          </Text>
        </Stack>
        <BaseField label={t("email")} error={errors.email?.message}>
          <Input
            type="email"
            dir="ltr"
            autoComplete="email"
            placeholder="name@company.com"
            {...register("email", {
              required: t("errors.email_required"),
              pattern: { value: /^\S+@\S+\.\S+$/, message: t("errors.email_invalid") },
            })}
          />
        </BaseField>
        {error && (
          <Text role="alert" color="red.600" fontSize="sm">
            {t(errorStatus(error) === 429 ? "errors.too_many" : "errors.failed")}
          </Text>
        )}
        <Button type="submit" loading={isPending} colorPalette="brand">
          {t("forgot.submit")}
        </Button>
        <Button asChild variant="ghost" size="sm">
          <Link to="/login">{t("back_to_login")}</Link>
        </Button>
      </Stack>
    </form>
  );
};

export default ForgotPasswordPage;
