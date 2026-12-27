import { useTranslation } from "react-i18next";
import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Box, Button, Input, Link as ChakraLink, Stack } from "@chakra-ui/react";
import { Controller, useForm } from "react-hook-form";
import { applyServerErrors } from "@/core/api/serverErrors";
import type { LoginVariables } from "@/dashboard/auth/types/auth.types";
import BaseCheckbox from "@/core/components/ui/form/BaseCheckbox";
import BaseField from "@/core/components/ui/form/BaseField";
import { PasswordInput } from "@/core/components/ui/form/password-input";
import { Link, useNavigate } from "react-router";

const LoginForm = () => {
  const { t } = useTranslation("auth");
  const {
    login: { mutate: loginMutate, isPending },
  } = useAuth();

  const navigate = useNavigate();
  const {
    register,
    control,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<LoginVariables>({ defaultValues: { remember: false } });

  const onSubmit = (data: LoginVariables) => {
    loginMutate(data, {
      onSuccess: ({ data }) => {
        if (data.two_factor_required) {
          navigate("/verify-2fa", { replace: true });
        } else {
          navigate("/dashboard", { replace: true });
        }
      },
      onError: (error) => applyServerErrors(error, setError),
    });
  };

  return (
    <Box
      w="100%"
      maxW="sm"
      p={6}
      borderWidth={1}
      borderColor="gray.200"
      borderRadius="xl"
      bg="white"
      boxShadow="sm"
    >
      <form onSubmit={handleSubmit(onSubmit)}>
        <Stack gap={3}>
          <BaseField
            label={t("login.email")}
            error={errors.email?.message}
            invalid={!!errors.email}
          >
            <Input
              type="email"
              autoComplete="username"
              placeholder="name@company.com"
              {...register("email", { required: t("login.email_required") })}
            />
          </BaseField>
          <BaseField
            label={t("login.password")}
            error={errors.password?.message}
            invalid={!!errors.password}
          >
            <PasswordInput
              autoComplete="current-password"
              placeholder={t("login.password_placeholder")}
              {...register("password", { required: t("login.password_required") })}
            />
          </BaseField>

          <Controller
            name="remember"
            control={control}
            render={({ field }) => (
              <BaseCheckbox
                label={t("login.remember")}
                checked={!!field.value}
                onCheckedChange={(e) => field.onChange(e.checked === true)}
              />
            )}
          />

          <Button
            type="submit"
            loading={isPending}
            w="full"
            colorPalette="brand"
            mt={1}
          >
            {t("login.submit")}
          </Button>
          <ChakraLink asChild alignSelf="center" fontSize="sm" color="brand.700">
            <Link to="/forgot-password">Forgot your password?</Link>
          </ChakraLink>
        </Stack>
      </form>
    </Box>
  );
};

export default LoginForm;
