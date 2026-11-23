import { useAuth } from "@/dashboard/auth/context/AuthProvider";
import { Box, Button, Input, Stack } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import type { LoginVariables } from "@/dashboard/auth/types/auth.types";
import BaseField from "@/core/components/ui/form/BaseField";
import { PasswordInput } from "@/core/components/ui/form/password-input";
import { useNavigate } from "react-router";

const LoginForm = () => {
  const {
    login: { mutate: loginMutate, isPending },
  } = useAuth();

  const { two_factor_required } = useAuth();
  const navigate = useNavigate();
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<LoginVariables>();

  const onSubmit = (data: LoginVariables) => {
    loginMutate(data, {
      onSuccess: () => {
        if (two_factor_required) {
          navigate("/verify-2fa", { replace: true });
        } else {
          navigate("/dashboard", { replace: true });
        }
      },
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
            label="Email Address"
            error={errors.email?.message}
            invalid={!!errors.email}
          >
            <Input
              type="email"
              placeholder="name@company.com"
              {...register("email", { required: "Email is required" })}
            />
          </BaseField>
          <BaseField
            label="Password"
            error={errors.password?.message}
            invalid={!!errors.password}
          >
            <PasswordInput
              placeholder="Enter your password"
              {...register("password", { required: "Password is required" })}
            />
          </BaseField>

          <Button
            type="submit"
            loading={isPending}
            w="full"
            colorPalette="brand"
            mt={1}
          >
            Log In
          </Button>
        </Stack>
      </form>
    </Box>
  );
};

export default LoginForm;
