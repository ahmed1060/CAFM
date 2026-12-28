import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { ChakraProvider, defaultSystem } from "@chakra-ui/react";
import { useForm } from "react-hook-form";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { UpdateUserPayload } from "../types/users.types";
import PlatformAccess from "./PlatformAccess";

vi.mock("react-i18next", () => ({ useTranslation: () => ({ t: (key: string) => key }) }));

afterEach(cleanup);

function Form({ role, onSave }: { role: string; onSave: (data: UpdateUserPayload) => void }) {
  const { control, handleSubmit, formState } = useForm<UpdateUserPayload>({
    defaultValues: { role, web_access: true, mobile_access: true },
  });
  return (
    <ChakraProvider value={defaultSystem}>
      <form onSubmit={handleSubmit(onSave)}>
        <PlatformAccess control={control} errors={formState.errors} />
        <button type="submit">save</button>
      </form>
    </ChakraProvider>
  );
}

const box = (name: string) => screen.getByRole("checkbox", { name }) as HTMLInputElement;

/** The checkbox tells the form a moment after the click. */
const toggle = async (name: string) => {
  const before = box(name).checked;
  fireEvent.click(box(name));
  await waitFor(() => expect(box(name).checked).toBe(!before));
};

describe("PlatformAccess", () => {
  it("saves the box that was closed", async () => {
    const onSave = vi.fn();
    render(<Form role="technician" onSave={onSave} />);
    await toggle("platform.web");
    fireEvent.click(screen.getByText("save"));
    await waitFor(() => expect(onSave).toHaveBeenCalled());
    expect(onSave.mock.calls[0][0]).toMatchObject({ web_access: false, mobile_access: true });
  });

  it("does not save a user with nowhere to work, and lets go once one is open again", async () => {
    const onSave = vi.fn();
    render(<Form role="technician" onSave={onSave} />);
    await toggle("platform.web");
    await toggle("platform.mobile");
    fireEvent.click(screen.getByText("save"));
    expect((await screen.findByRole("alert")).textContent).toBe("platform.choose_one");
    expect(onSave).not.toHaveBeenCalled();

    await toggle("platform.mobile");
    await waitFor(() => expect(screen.queryByRole("alert")).toBeNull());
    fireEvent.click(screen.getByText("save"));
    await waitFor(() => expect(onSave).toHaveBeenCalled());
  });

  it("keeps both open for a super admin", () => {
    render(<Form role="super_admin" onSave={vi.fn()} />);
    expect(box("platform.web").checked && box("platform.mobile").checked).toBe(true);
    expect(box("platform.web").disabled && box("platform.mobile").disabled).toBe(true);
  });
});
