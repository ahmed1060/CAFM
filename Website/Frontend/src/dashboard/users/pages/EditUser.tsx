import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import { Box, Button, HStack, VStack } from "@chakra-ui/react";
import SolidTopBar from "../../../core/components/layout/pages/SolidTopBar";
import PersonalInformation from "../components/PersonalInformation";
import RoleSelection from "../components/RoleSelection";
import PlatformAccess from "../components/PlatformAccess";
import AccountSettings from "../components/AccountSettings";
import CompanyAndSiteAssignment from "../components/CompanyAndSiteAssignment";
import UserStatusSection from "../components/UserStatusSection";
import { useNavigate, useParams } from "react-router";
import { useForm } from "react-hook-form";
import { applyServerErrors } from "@/core/api/serverErrors";
import type { UpdateUserPayload } from "../types/users.types";
import { useGetUser } from "../hooks/usersQueries";
import { FiEdit } from "react-icons/fi";
import { useTranslation } from "react-i18next";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useUpdateUser } from "../hooks/usersMutations";
import { usePermissions } from "@/core/hooks/usePermissions";

export default function EditUser() {
  const { checkPermission } = usePermissions();
  const { t } = useTranslation("users");
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const { data: userData, isLoading: isLoadingUser, error } = useGetUser(Number(id));
  const { mutate: updateUser, isPending } = useUpdateUser(Number(id));

  const {
    register,
    control,
    setValue,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<UpdateUserPayload>({
    values: {
      active: userData?.data?.status === 1,
      status: userData?.data?.status,
      web_access: userData?.data?.web_access,
      mobile_access: userData?.data?.mobile_access,
      role: userData?.data?.role,
      current_site_id: userData?.data?.current_site_id,
      site_ids: userData?.data?.sites?.map((s) => s.id) || [],
      company_id: userData?.data?.company_id,
      department_ids: userData?.data?.department_ids || [],
      user_id: userData?.data?.id ?? Number(id),
      first_name: userData?.data?.first_name,
      middle_name: userData?.data?.middle_name,
      last_name: userData?.data?.last_name,
      email: userData?.data?.email,
      phone: userData?.data?.phone,
    },
  });

  const onSubmit = (data: UpdateUserPayload) => {
    const payload = { ...data };
    if (!payload.password) {
      delete payload.password;
    }
    delete payload.password_confirmation;

    updateUser(payload, {
      onSuccess: () => {
        navigate(-1);
      },
      onError: (error) => applyServerErrors(error, setError),
    });
  };
  if (isLoadingUser)
    return (
      <Box p={10}>
        <BaseLoader />
      </Box>
    );
  if (error && !userData) return <LoadErrorState error={error} onBack={() => navigate("/users")} />;
  return (
    <VStack w="full" as="form" onSubmit={handleSubmit(onSubmit)}>
      <SolidTopBar
        title={t("edit_user.header.title")}
        description={t("edit_user.header.description")}
        props={{
          flexDirection: { base: "column", lg: "row" },
        }}>
        <HStack gap={2}>
          <Button
            variant="outline"
            size="sm"
            type="button"
            onClick={() => navigate(-1)}>
            {t("edit_user.actions.cancel")}
          </Button>
          <Button
            size="sm"
            bg="brand.600"
            variant="solid"
            type="submit"
            loading={isPending || isLoadingUser}>
            <FiEdit />
            {t("edit_user.actions.save")}
          </Button>
        </HStack>
      </SolidTopBar>
      <Box w="full" maxW="6xl" p="5" spaceY="4">
        {/* user  info */}
        <PersonalInformation
          register={register}
          errors={errors}
          isEditMode={true}
        />

        {/* user role */}
        <RoleSelection
          control={control}
          isEditMode={true}
          isDisabled={!checkPermission("users.change_role")}
        />

        {/* web, mobile or both */}
        <PlatformAccess control={control} errors={errors} />

        {/* user current status */}
        <UserStatusSection
          control={control}
          isDisabled={
            !checkPermission("users.suspend") &&
            !checkPermission("users.activate")
          }
        />

        {/* sites & departments */}
        <CompanyAndSiteAssignment
          control={control}
          setValue={setValue}
          errors={errors}
          isEditMode={true}
          isDisabled={!checkPermission("users.assign_to_site")}
        />

        {/* change account password */}
        <AccountSettings
          register={register}
          control={control}
          errors={errors}
          isEditMode={true}
        />
      </Box>
    </VStack>
  );
}
