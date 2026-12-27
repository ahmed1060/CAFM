import { HStack, Text, VStack, Button, Badge } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import {
  useGetUsersList,
  useGetUser,
} from "@/dashboard/users/hooks/usersQueries";
import { useEffect, useState } from "react";
import { LuPlus } from "react-icons/lu";
import BaseDialog from "@/core/components/ui/dialogs/BaseDialog";
import PersonalInformation from "@/dashboard/users/components/PersonalInformation";
import RoleSelection from "@/dashboard/users/components/RoleSelection";
import CompanyAndSiteAssignment from "@/dashboard/users/components/CompanyAndSiteAssignment";
import AccountSettings from "@/dashboard/users/components/AccountSettings";
import { useForm } from "react-hook-form";
import {
  useCreateUser,
  useUpdateUser,
  useDeleteUser,
} from "@/dashboard/users/hooks/usersMutations";
import type {
  UpdateUserPayload,
  CreateUserPayload,
  UsersType,
} from "@/dashboard/users/types/users.types";
import OnboardingUsersTable from "../tables/OnboardingUsersTable";
import { useParams } from "react-router";

interface UsersStepProps {
  onUpdate: (count: number) => void;
}

export default function UsersStep({ onUpdate }: UsersStepProps) {
  const { t } = useTranslation(["onboarding", "users"]);
  const { id: siteId } = useParams();
  const [isAddOpen, setIsAddOpen] = useState(false);
  const [editId, setEditId] = useState<string | number | null>(null);
  const [isDeleteOpen, setIsDeleteOpen] = useState(false);
  const [selectedUser, setSelectedUser] = useState<UsersType | null>(null);

  const [params, setParams] = useState<any>({
    page: 1,
    per_page: 10,
    site_id: siteId,
  });

  const { data: usersData, isFetching } = useGetUsersList(params);
  const { mutate: createUser, isPending: isAdding } = useCreateUser();
  const { mutate: updateUser, isPending: isUpdating } = useUpdateUser(
    editId || "",
  );
  const { mutate: deleteUser, isPending: isDeleting } = useDeleteUser();

  const { data: userData } = useGetUser(editId || "");

  const users = usersData?.data?.data || [];
  const meta = usersData?.data?.meta;
  const count = meta?.total || 0;

  useEffect(() => {
    onUpdate(count);
  }, [count, onUpdate]);

  const {
    register,
    control,
    setValue,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<UpdateUserPayload>({
    defaultValues: {
      active: true,
      role: "",
      user_id: 0,
    },
  });

  useEffect(() => {
    if (userData?.data) {
      const user = userData.data;
      reset({
        first_name: user.first_name,
        last_name: user.last_name,
        email: user.email,
        phone: user.phone || undefined,
        role: user.role,
        active: !!user.status,
        user_id: Number(user.id),
        company_id: user.company_id,
        current_site_id: user.current_site_id,
        site_ids: user.sites?.map((s) => s.id) || [],
        department_ids: user.department_ids || [],
      });
    }
  }, [userData, reset]);

  const onSubmit = (data: UpdateUserPayload) => {
    if (editId) {
      updateUser(data, {
        onSuccess: () => {
          setEditId(null);
          reset();
        },
      });
    } else {
      createUser(data as CreateUserPayload, {
        onSuccess: () => {
          setIsAddOpen(false);
          reset();
        },
      });
    }
  };

  const onInvalid = (errors: any) => {
    console.error("UsersStep Validation Errors:", errors);
    const getFirstErrorName = (obj: any, prefix = ""): string | null => {
      const keys = Object.keys(obj);
      if (keys.length === 0) return null;
      const firstKey = keys[0];
      const value = obj[firstKey];
      const currentName = prefix ? `${prefix}.${firstKey}` : firstKey;
      if (value.message) return currentName;
      return getFirstErrorName(value, currentName);
    };

    const firstErrorName = getFirstErrorName(errors);
    if (firstErrorName) {
      const element = document.getElementsByName(firstErrorName)[0];
      if (element) {
        element.scrollIntoView({ behavior: "smooth", block: "center" });
        element.focus();
      }
    }
  };

  const handlePageChange = (page: number) => {
    setParams((prev: any) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (per_page: string) => {
    setParams((prev: any) => ({
      ...prev,
      per_page: Number(per_page),
      page: 1,
    }));
  };

  const handleSearch = (search_key: string) => {
    setParams((prev: any) => ({ ...prev, search_key, page: 1 }));
  };

  const handleDelete = () => {
    if (selectedUser) {
      deleteUser(selectedUser.id, {
        onSuccess: () => {
          setIsDeleteOpen(false);
          setSelectedUser(null);
        },
      });
    }
  };

  return (
    <VStack align="stretch" gap={4}>
      <BaseDialog
        title={t("onboarding:modals.delete_user")}
        description={t("onboarding:modals.delete_user_desc")}
        open={isDeleteOpen}
        onOpenChange={(e) => setIsDeleteOpen(e.open)}>
        <Text mb="4">
          {t("onboarding:modals.confirm_delete_msg")}{" "}
          <Badge colorPalette="red">{selectedUser?.full_name}</Badge>?
        </Text>
        <HStack justify="end" gap={3}>
          <Button variant="outline" onClick={() => setIsDeleteOpen(false)}>
            {t("onboarding:actions.cancel")}
          </Button>
          <Button
            colorPalette="red"
            loading={isDeleting}
            onClick={handleDelete}>
            {t("onboarding:actions.delete")}
          </Button>
        </HStack>
      </BaseDialog>

      <OnboardingUsersTable
        users={users}
        isLoading={isFetching}
        meta={meta}
        onPageChange={handlePageChange}
        onPageSizeChange={handlePageSizeChange}
        onSearch={handleSearch}
        onEdit={(item) => setEditId(item.id)}
        onDelete={(item) => {
          setSelectedUser(item);
          setIsDeleteOpen(true);
        }}
        tableHeadingSlot={
          <HStack justifyContent="end" alignItems="center">
            <Button size="sm" variant="outline" disabled>
              {t("onboarding:actions.import_users", {
                defaultValue: "Import Users",
              })}
            </Button>
            <Button size="sm" onClick={() => setIsAddOpen(true)}>
              <LuPlus /> {t("onboarding:actions.add_user")}
            </Button>
          </HStack>
        }
      />

      <BaseDialog
        open={isAddOpen || !!editId}
        onOpenChange={(e) => {
          if (!e.open) {
            setIsAddOpen(false);
            setEditId(null);
            reset();
          }
        }}
        title={
          editId
            ? t("users:edit_user.header.title", "Edit User")
            : t("onboarding:actions.add_user")
        }>
        <form onSubmit={handleSubmit(onSubmit, onInvalid)}>
          <VStack align="stretch" gap={4}>
            <PersonalInformation
              register={register as any}
              errors={errors as any}
            />
            <RoleSelection control={control as any} />
            <CompanyAndSiteAssignment
              control={control as any}
              setValue={setValue as any}
              errors={errors as any}
            />
            <AccountSettings
              register={register as any}
              control={control as any}
              errors={errors as any}
            />
            <Button type="submit" loading={isAdding || isUpdating} width="full">
              {editId
                ? t("edit_user.actions.update", "Update User")
                : t("add_user.actions.create")}
            </Button>
          </VStack>
        </form>
      </BaseDialog>
    </VStack>
  );
}
